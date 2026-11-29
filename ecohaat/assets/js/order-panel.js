/**
 * Eco হাট BD — hero ordering panel.
 *
 * Flow: category → 1. product (accordion, open by default, folds after a choice)
 *       → 2. size & quantity (always visible) → 3. your details (accordion, opens
 *       after the first size/quantity change) → summary → confirm.
 *
 * Shows an instant estimate, then replaces it with the authoritative server quote
 * (?wc-ajax=ecohaat_quote). Booking posts to ?wc-ajax=ecohaat_book_order.
 */
( function () {
	'use strict';

	// "Copy number" buttons (bulk-order box).
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-eh="copy"]' );
		if ( ! btn ) { return; }
		var label = btn.querySelector( 'span' );
		var done = function () {
			if ( ! label ) { return; }
			var original = label.textContent;
			label.textContent = btn.getAttribute( 'data-done' );
			btn.classList.add( 'is-done' );
			setTimeout( function () { label.textContent = original; btn.classList.remove( 'is-done' ); }, 1600 );
		};
		var text = btn.getAttribute( 'data-copy' );
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( done );
		} else {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try { document.execCommand( 'copy' ); done(); } catch ( err ) {}
			area.remove();
		}
	} );

	var cfg = window.ecohaatOrder;
	var root = document.getElementById( 'order' );
	if ( ! cfg || ! root || ! cfg.catalog || ! cfg.catalog.length ) {
		return;
	}

	var t = cfg.i18n;
	var catalog = cfg.catalog;
	var tiers = cfg.tiers || [];
	var bulkKg = Number( cfg.bulkKg ) || 0; // wp_localize_script stringifies top-level scalars.
	var BN = '০১২৩৪৫৬৭৮৯';

	function el( key, ctx ) {
		return ( ctx || root ).querySelector( '[data-eh="' + key + '"]' );
	}
	var form = el( 'form' );
	var nodes = {
		tabs: Array.prototype.slice.call( root.querySelectorAll( '.eh-tab' ) ),
		products: el( 'products' ),
		productValue: el( 'product-value' ),
		accProduct: el( 'acc-product' ),
		accDetails: el( 'acc-details' ),
		detailsValue: el( 'details-value' ),
		options: el( 'options' ),
		addons: el( 'addons' ),
		addonsGroup: el( 'addons-group' ),
		qty: el( 'qty' ),
		weight: el( 'weight' ),
		summary: el( 'summary' ),
		summaryList: el( 'summary-list' ),
		total: el( 'total' ),
		nudge: el( 'nudge' ),
		bulkAlert: el( 'bulk-alert' ),
		bulkText: el( 'bulk-text' ),
		bulkLink: el( 'bulk-link' ),
		addBtn: el( 'add-to-cart' ),
		bookBtn: el( 'book' ),
		feedback: el( 'feedback' ),
		info: el( 'info' ),
		fillHint: el( 'fill-hint' ),
		delivery: el( 'delivery' ),
		deliveryText: el( 'delivery-text' ),
		success: el( 'success' ),
		mbar: document.querySelector( '[data-eh="mbar"]' ),
		mbarTotal: document.querySelector( '[data-eh="mbar-total"]' ),
	};

	/* ---------- Formatting ---------- */

	function local( str ) {
		str = String( str );
		return cfg.lang === 'bn' ? str.replace( /\d/g, function ( d ) { return BN[ d ]; } ) : str;
	}
	function ascii( str ) {
		return String( str ).replace( /[০-৯]/g, function ( c ) { return BN.indexOf( c ); } );
	}
	function money( n ) {
		var c = cfg.currency;
		var parts = Math.abs( Number( n ) || 0 ).toFixed( c.decimals ).split( '.' );
		var s = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, c.thousand ) + ( parts[ 1 ] ? c.decimal + parts[ 1 ] : '' );
		var sym = c.symbol.trim();
		if ( c.position === 'right' ) { s = s + sym; }
		else if ( c.position === 'right_space' ) { s = s + ' ' + sym; }
		else if ( c.position === 'left_space' ) { s = sym + ' ' + s; }
		else { s = sym + s; }
		return local( ( n < 0 ? '−' : '' ) + s );
	}
	function kg( weight ) {
		if ( ! weight ) { return ''; }
		return local( Math.round( weight * 100 ) / 100 ) + ' ' + t.kg;
	}
	function sprintf( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return str.replace( /%(\d+\$)?s/g, function ( m, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}
	function make( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) { n.className = cls; }
		if ( text !== undefined ) { n.textContent = text; }
		return n;
	}
	function tierFor( weight ) {
		var match = null;
		tiers.forEach( function ( tier ) { if ( weight + 1e-9 >= tier.min ) { match = tier; } } );
		return match;
	}
	function offerText( tier ) {
		if ( ! tier ) { return ''; }
		if ( tier.percent > 0 && tier.free ) { return sprintf( t.offerBoth, local( tier.percent ) ); }
		if ( tier.percent > 0 ) { return sprintf( t.offerPct, local( tier.percent ) ); }
		return tier.free ? t.freeDelivery : '';
	}

	/* ---------- State ---------- */

	var zoneInput = form.querySelector( 'input[name="zone"]:checked' ) || form.querySelector( 'input[name="zone"]' );
	var state = {
		cat: 0,
		product: null,
		option: null,
		qty: 1,
		addons: [],
		zone: zoneInput ? zoneInput.value : '',
		quote: null,
		busy: false,
		detailsTouched: false,
	};

	function cat() { return catalog[ state.cat ]; }
	function product() {
		var list = cat().products;
		for ( var i = 0; i < list.length; i++ ) { if ( list[ i ].id === state.product ) { return list[ i ]; } }
		return null;
	}
	function option() {
		var p = product();
		if ( ! p ) { return null; }
		for ( var i = 0; i < p.options.length; i++ ) { if ( p.options[ i ].id === state.option ) { return p.options[ i ]; } }
		return null;
	}
	function firstInStock( options ) {
		for ( var i = 0; i < options.length; i++ ) { if ( options[ i ].inStock ) { return options[ i ]; } }
		return null;
	}

	/* ---------- Accordion ---------- */

	function setOpen( acc, open ) {
		if ( ! acc ) { return; }
		var head = acc.querySelector( '.eh-acc__head' );
		var body = acc.querySelector( '.eh-acc__body' );
		acc.classList.toggle( 'is-open', open );
		head.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		body.hidden = ! open;
	}
	function isOpen( acc ) {
		return acc && acc.classList.contains( 'is-open' );
	}
	[ nodes.accProduct, nodes.accDetails ].forEach( function ( acc ) {
		acc.querySelector( '.eh-acc__head' ).addEventListener( 'click', function () {
			setOpen( acc, ! isOpen( acc ) );
			if ( acc === nodes.accDetails ) { state.detailsTouched = true; }
		} );
	} );

	function openDetails( focus ) {
		setOpen( nodes.accDetails, true );
		if ( focus ) {
			setTimeout( function () { form.elements.name.focus( { preventScroll: true } ); }, 30 );
		}
	}

	function updateDetailsValue() {
		var parts = [ form.elements.name.value.trim(), form.elements.phone.value.trim() ].filter( Boolean );
		nodes.detailsValue.textContent = parts.join( ' · ' );
	}

	/* ---------- Rendering ---------- */

	function renderProducts() {
		nodes.products.textContent = '';
		cat().products.forEach( function ( p ) {
			var label = make( 'label', 'eh-product' );
			var input = make( 'input' );
			input.type = 'radio';
			input.name = 'product';
			input.value = p.id;
			input.checked = p.id === state.product;
			input.disabled = ! firstInStock( p.options );

			var thumb = make( 'span', 'eh-product__thumb' );
			if ( p.image ) {
				var img = make( 'img' );
				img.src = p.image;
				img.alt = '';
				img.width = 40;
				img.height = 40;
				img.loading = 'lazy';
				thumb.appendChild( img );
			} else {
				thumb.innerHTML = cat().iconSvg; // Theme-generated SVG.
			}

			var body = make( 'span', 'eh-product__body' );
			body.appendChild( make( 'span', 'eh-product__name', p.name ) );

			var price = make( 'span', 'eh-product__price' );
			if ( input.disabled ) {
				price.textContent = t.outOfStock;
			} else {
				price.appendChild( make( 'b', '', money( p.from.price ) ) );
				price.appendChild( make( 'small', '', '/ ' + p.from.label ) );
			}

			label.appendChild( input );
			label.appendChild( thumb );
			label.appendChild( body );
			label.appendChild( price );

			var item = make( 'div', 'eh-pitem' );
			item.appendChild( label );
			var info = make( 'button', 'eh-pinfo' );
			info.type = 'button';
			info.setAttribute( 'data-product', p.id );
			info.setAttribute( 'aria-label', sprintf( t.aboutProduct, p.name ) );
			info.innerHTML = cfg.infoIcon; // Theme-generated SVG.
			item.appendChild( info );
			nodes.products.appendChild( item );
		} );
		var p = product();
		nodes.productValue.textContent = p ? p.name : '';
	}

	function renderOptions() {
		var p = product();
		nodes.options.textContent = '';
		if ( ! p ) { return; }
		p.options.forEach( function ( o ) {
			var label = make( 'label', 'eh-chip' );
			var input = make( 'input' );
			input.type = 'radio';
			input.name = 'option';
			input.value = o.id;
			input.checked = o.id === state.option;
			input.disabled = ! o.inStock;

			var tier = tierFor( o.weight );
			var text = make( 'span', 'eh-chip__text' );
			if ( tier && tier.percent > 0 && o.inStock ) {
				text.appendChild( make( 'span', 'eh-chip__tag', sprintf( t.offerPct, local( tier.percent ) ) ) );
			}
			text.appendChild( make( 'span', 'eh-chip__size', o.label ) );
			var price = make( 'span', 'eh-chip__price' );
			if ( ! o.inStock ) {
				price.textContent = t.outOfStock;
			} else if ( tier && tier.percent > 0 ) {
				price.appendChild( make( 'b', '', money( o.price * ( 1 - tier.percent / 100 ) ) ) );
				price.appendChild( make( 'del', '', money( o.price ) ) );
			} else {
				price.appendChild( make( 'b', '', money( o.price ) ) );
			}
			text.appendChild( price );
			if ( tier && tier.free && o.inStock ) {
				text.appendChild( make( 'span', 'eh-chip__perk', t.freeDelivery ) );
			}

			label.appendChild( input );
			label.appendChild( text );
			nodes.options.appendChild( label );
		} );
	}

	function renderAddons() {
		var p = product();
		nodes.addons.textContent = '';
		var has = p && p.addons && p.addons.length;
		nodes.addonsGroup.hidden = ! has;
		if ( ! has ) { return; }
		p.addons.forEach( function ( a ) {
			var label = make( 'label', 'eh-addon' );
			var input = make( 'input' );
			input.type = 'checkbox';
			input.name = 'addons[]';
			input.value = a.id;
			input.checked = state.addons.indexOf( a.id ) !== -1;
			var text = make( 'span', 'eh-addon__text' );
			text.appendChild( make( 'span', 'eh-addon__label', a.label ) );
			text.appendChild( make( 'span', 'eh-addon__price' + ( a.price > 0 ? '' : ' is-free' ), a.price > 0 ? '+' + money( a.price ) + ' ' + ( a.mode === 'item' ? t.perItem : t.perOrder ) : t.free ) );
			label.appendChild( input );
			label.appendChild( text );
			nodes.addons.appendChild( label );
		} );
	}

	function row( term, value, cls, sub ) {
		var dt = make( 'dt', cls || '' );
		dt.appendChild( document.createTextNode( term ) );
		if ( sub ) { dt.appendChild( make( 'small', '', sub ) ); }
		nodes.summaryList.appendChild( dt );
		var dd = make( 'dd', cls || '' );
		if ( value instanceof Node ) { dd.appendChild( value ); } else { dd.textContent = value; }
		nodes.summaryList.appendChild( dd );
	}

	function renderSummary( q, pending ) {
		nodes.summaryList.textContent = '';
		nodes.summary.classList.toggle( 'is-pending', !! pending );
		if ( ! q ) {
			nodes.total.textContent = '—';
			if ( nodes.mbarTotal ) { nodes.mbarTotal.textContent = '—'; }
			nodes.nudge.hidden = true;
			return;
		}
		row( q.product, money( q.subtotal ), 'is-item', q.option + ' × ' + local( q.quantity ) );
		q.addons.forEach( function ( a ) {
			row( '+ ' + a.label, a.amount > 0 ? money( a.amount ) : t.free, 'is-addon' );
		} );
		if ( q.discount > 0 ) {
			var off = make( 'span', '', money( -q.discount ) );
			row( sprintf( t.discountLine, local( q.discountPct ) ), off, 'is-discount' );
		}
		if ( q.zone ) {
			if ( q.freeDelivery ) {
				var free = make( 'span' );
				free.appendChild( make( 'del', '', money( q.deliveryRegular ) ) );
				free.appendChild( document.createTextNode( ' ' + t.free ) );
				row( t.delivery, free, 'is-good' );
			} else {
				row( t.delivery, money( q.delivery ), '', q.zoneCount > 1 ? q.zoneLabel : '' );
			}
		} else if ( q.deliveryNote ) {
			row( t.delivery, q.deliveryNote, 'is-muted' );
		}
		nodes.total.textContent = money( q.total );
		if ( nodes.mbarTotal ) { nodes.mbarTotal.textContent = money( q.total ); }
		if ( nodes.deliveryText && q.zone ) {
			nodes.deliveryText.textContent = q.freeDelivery ? t.deliveryFreeLine : sprintf( t.deliveryLine, money( q.deliveryRegular ) );
			nodes.delivery.classList.toggle( 'is-free', !! q.freeDelivery );
		}

		// Nudge: "Add 1 kg more and get 10% off".
		var n = q.nextOffer;
		if ( n && ! q.isBulk ) {
			var msg = n.percent > 0 && n.free ? t.nudgeBoth : ( n.free ? t.nudgeFree : t.nudgePct );
			nodes.nudge.textContent = sprintf( msg, kg( n.needKg ), local( n.percent ) );
			nodes.nudge.hidden = false;
		} else if ( q.savings > 0 ) {
			nodes.nudge.textContent = sprintf( t.savings, money( q.savings ) );
			nodes.nudge.hidden = false;
		} else {
			nodes.nudge.hidden = true;
		}
		nodes.nudge.classList.toggle( 'is-saved', ! n && q.savings > 0 );
	}

	// Confirm stays inactive until the required details are valid.
	function formReady() {
		var c = customer();
		return PHONE.test( c.phone ) && c.details.length >= 5;
	}

	function refreshActions() {
		var bulk = !! ( state.lastQuote && state.lastQuote.isBulk );
		var ready = formReady();
		if ( nodes.addBtn ) { nodes.addBtn.disabled = bulk || state.busy; }
		nodes.bookBtn.disabled = bulk || state.busy || ! ready;
		nodes.bookBtn.setAttribute( 'aria-describedby', ready ? '' : 'eh-fill-hint' );
		nodes.fillHint.hidden = ready || bulk;
	}

	function renderBulk( q ) {
		var bulk = !! ( q && q.isBulk );
		state.lastQuote = q;
		nodes.bulkAlert.hidden = ! bulk;
		refreshActions();
		if ( bulk ) {
			nodes.bulkText.textContent = sprintf( t.bulkReached, t.thresholdKg );
			var msg = sprintf( t.quoteMessage, q.product, q.option, local( q.quantity ) );
			nodes.bulkLink.href = cfg.whatsapp ? cfg.whatsapp + '?text=' + encodeURIComponent( msg ) : ( cfg.phoneHref || '#' );
		}
	}

	/* ---------- Pricing ---------- */

	// Instant estimate mirroring inc/pricing.php; replaced by the server quote.
	function estimate() {
		var p = product();
		var o = option();
		if ( ! p || ! o ) { return null; }
		var qty = state.qty;
		var perItem = 0;
		var perOrder = 0;
		var lines = [];
		p.addons.forEach( function ( a ) {
			if ( state.addons.indexOf( a.id ) === -1 ) { return; }
			if ( a.mode === 'item' ) { perItem += a.price; } else { perOrder += a.price; }
			lines.push( { id: a.id, label: a.label, price: a.price, mode: a.mode, amount: a.mode === 'item' ? a.price * qty : a.price } );
		} );
		var weight = o.weight * qty;
		var tier = tierFor( weight );
		var subtotal = o.price * qty;
		var discount = tier ? Math.round( subtotal * tier.percent / 100 ) : 0;
		var zoneKeys = Object.keys( cfg.zones || {} );
		var zone = cfg.zones && cfg.zones[ state.zone ];
		var free = !! ( tier && tier.free );
		var deliveryRegular = zone ? zone.charge : 0;
		var delivery = free ? 0 : deliveryRegular;
		var next = null;
		tiers.some( function ( c ) {
			if ( c.min > weight + 1e-9 && ( ! tier || c.percent > tier.percent || ( c.free && ! free ) ) ) {
				next = { needKg: c.min - weight, percent: ( ! tier || c.percent > tier.percent ) ? c.percent : 0, free: c.free && ! free };
				return true;
			}
			return false;
		} );
		return {
			product: p.name,
			option: o.label,
			quantity: qty,
			unitPrice: o.price,
			subtotal: subtotal,
			addons: lines,
			addonsTotal: perItem * qty + perOrder,
			discount: discount,
			discountPct: tier ? tier.percent : 0,
			freeDelivery: free,
			nextOffer: next,
			zone: zone ? state.zone : '',
			zoneLabel: zone ? zone.label : '',
			zoneCount: zoneKeys.length,
			delivery: delivery,
			deliveryRegular: deliveryRegular,
			deliveryNote: zone ? '' : t.atCheckout,
			savings: Math.max( 0, ( o.regular - o.price ) * qty ) + discount + ( free ? deliveryRegular : 0 ),
			weightKg: weight,
			isBulk: bulkKg > 0 && weight > bulkKg + 1e-9,
			total: subtotal + perItem * qty + perOrder - discount + delivery,
		};
	}

	function payload( extra ) {
		var p = product();
		var data = new URLSearchParams();
		data.append( 'product_id', p ? p.id : 0 );
		data.append( 'variation_id', p && p.type === 'variable' ? state.option : 0 );
		data.append( 'quantity', state.qty );
		data.append( 'zone', state.zone );
		state.addons.forEach( function ( id ) { data.append( 'addons[]', id ); } );
		if ( extra ) {
			Object.keys( extra ).forEach( function ( k ) { data.append( k, extra[ k ] ); } );
		}
		return data;
	}

	function endpoint( name ) {
		var url = cfg.endpoint.replace( '%%endpoint%%', name );
		return url + ( url.indexOf( '?' ) === -1 ? '?' : '&' ) + 'ecohaat_lang=' + encodeURIComponent( cfg.lang );
	}

	function post( name, data, signal ) {
		return fetch( endpoint( name ), {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: data.toString(),
			signal: signal,
		} ).then( function ( res ) {
			return res.json().catch( function () { return { success: false, data: { message: t.genericError } }; } );
		} );
	}

	var quoteTimer = null;
	var quoteCtrl = null;
	var quoteSeq = 0;

	function showWeight( w ) {
		nodes.weight.textContent = w ? sprintf( t.totalWeight, kg( w ) ) : '';
	}

	function update() {
		var est = estimate();
		state.quote = null;
		renderSummary( est, true );
		renderBulk( est );
		showWeight( est && est.weightKg );
		clearTimeout( quoteTimer );
		if ( ! est ) { return; }
		quoteTimer = setTimeout( fetchQuote, 140 );
	}

	function fetchQuote() {
		if ( quoteCtrl ) { quoteCtrl.abort(); }
		quoteCtrl = 'AbortController' in window ? new AbortController() : null;
		var seq = ++quoteSeq;
		post( 'ecohaat_quote', payload(), quoteCtrl && quoteCtrl.signal )
			.then( function ( res ) {
				if ( seq !== quoteSeq ) { return; }
				if ( res.success ) {
					state.quote = res.data;
					renderSummary( res.data, false );
					renderBulk( res.data );
					showWeight( res.data.weightKg );
				} else {
					renderSummary( estimate(), false );
					setFeedback( ( res.data && res.data.message ) || t.genericError, 'error' );
				}
			} )
			.catch( function ( err ) {
				if ( err && err.name === 'AbortError' ) { return; }
				nodes.summary.classList.remove( 'is-pending' );
			} );
	}

	/* ---------- Selection ---------- */

	function selectCategory( index, focus ) {
		state.cat = index;
		nodes.tabs.forEach( function ( tab, i ) {
			var on = i === index;
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
			if ( on && focus ) { tab.focus(); }
		} );
		var first = null;
		cat().products.some( function ( p ) { if ( firstInStock( p.options ) ) { first = p; return true; } return false; } );
		selectProduct( first ? first.id : cat().products[ 0 ].id );
		setOpen( nodes.accProduct, true );
	}

	function selectProduct( id ) {
		var previous = option();
		state.product = id;
		state.addons = [];
		var p = product();
		var keep = null;
		if ( previous && p ) {
			p.options.forEach( function ( o ) { if ( o.inStock && o.label === previous.label ) { keep = o; } } );
		}
		var chosen = keep || ( p ? firstInStock( p.options ) : null );
		state.option = chosen ? chosen.id : null;
		renderProducts();
		renderOptions();
		renderAddons();
		clampQty();
		update();
	}

	function clampQty() {
		var o = option();
		var max = o ? o.max : 999;
		var n = parseInt( ascii( state.qty ), 10 );
		if ( ! n || n < 1 ) { n = 1; }
		if ( n > max ) { n = max; }
		state.qty = n;
		nodes.qty.value = local( n );
	}

	// After the first size/quantity choice, reveal "Your details".
	function afterSizeInteraction() {
		if ( ! state.detailsTouched && ! isOpen( nodes.accDetails ) ) {
			state.detailsTouched = true;
			openDetails( false );
		}
	}

	/* ---------- Feedback & validation ---------- */

	function setFeedback( html, type, isHtml ) {
		nodes.feedback.className = 'eh-feedback' + ( type ? ' is-' + type : '' );
		if ( isHtml ) { nodes.feedback.innerHTML = html; } else { nodes.feedback.textContent = html || ''; }
	}

	function fieldError( name, message ) {
		var input = form.elements[ name ];
		var holder = form.querySelector( '[data-error="' + name + '"]' );
		if ( input ) {
			if ( message ) { input.setAttribute( 'aria-invalid', 'true' ); } else { input.removeAttribute( 'aria-invalid' ); }
		}
		if ( holder ) { holder.textContent = message || ''; }
	}

	var FIELDS = [ 'name', 'phone', 'details' ];
	var PHONE = /^(?:\+?88)?01[3-9]\d{8}$/;

	function customer() {
		return {
			name: form.elements.name.value.trim(),
			phone: ascii( form.elements.phone.value ).replace( /[\s\-()]/g, '' ),
			details: form.elements.details.value.trim(),
			suggestions: form.elements.suggestions.value.trim(),
			website: form.elements.website.value,
		};
	}

	function validate( c, required ) {
		var errors = {};
		if ( c.phone && ! PHONE.test( c.phone ) ) { errors.phone = t.phoneInvalid; }
		if ( required ) {
			if ( ! c.phone ) { errors.phone = t.phoneRequired; }
			if ( c.details.length < 5 ) { errors.details = t.detailsRequired; }
		}
		return errors;
	}

	function showErrors( errors ) {
		FIELDS.forEach( function ( n ) { fieldError( n, '' ); } );
		var first = null;
		FIELDS.forEach( function ( n ) {
			if ( errors[ n ] ) {
				fieldError( n, errors[ n ] );
				if ( ! first ) { first = form.elements[ n ]; }
			}
		} );
		if ( first ) {
			openDetails( false );
			first.focus();
		}
		return !! first;
	}

	function setBusy( button, busy, label ) {
		state.busy = busy;
		refreshActions();
		var span = button.querySelector( 'span' );
		if ( busy ) {
			button.dataset.label = span.textContent;
			span.textContent = label;
			button.classList.add( 'is-loading' );
		} else {
			if ( button.dataset.label ) { span.textContent = button.dataset.label; }
			button.classList.remove( 'is-loading' );
			renderBulk( state.quote || estimate() );
		}
	}

	function handleError( res ) {
		var data = ( res && res.data ) || {};
		if ( data.nonce ) { cfg.nonce = data.nonce; }
		if ( data.fields ) { showErrors( data.fields ); }
		setFeedback( data.message || t.genericError, 'error' );
	}

	function escapeHtml( s ) {
		return String( s ).replace( /[&<>"']/g, function ( ch ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ ch ];
		} );
	}

	/* ---------- Actions ---------- */

	function addToCart() {
		var c = customer();
		if ( showErrors( validate( c, false ) ) ) { setFeedback( t.fixErrors, 'error' ); return; }
		setFeedback( '' );
		setBusy( nodes.addBtn, true, t.adding );
		post( 'ecohaat_add_to_cart', payload( Object.assign( { nonce: cfg.nonce }, c ) ) )
			.then( function ( res ) {
				setBusy( nodes.addBtn, false );
				if ( ! res.success ) { handleError( res ); return; }
				cfg.nonce = res.data.nonce || cfg.nonce;
				setFeedback(
					escapeHtml( t.added ) + ' (' + local( res.data.cartCount ) + ') <a href="' + encodeURI( cfg.cartUrl ) + '">' + escapeHtml( t.viewCart ) + '</a> · <a href="' + encodeURI( cfg.checkoutUrl ) + '">' + escapeHtml( t.checkout ) + '</a>',
					'success',
					true
				);
				if ( window.jQuery ) { window.jQuery( document.body ).trigger( 'wc_fragment_refresh' ); }
				document.dispatchEvent( new CustomEvent( 'ecohaat:added-to-cart', { detail: res.data } ) );
			} )
			.catch( function () { setBusy( nodes.addBtn, false ); setFeedback( t.genericError, 'error' ); } );
	}

	function book( event ) {
		event.preventDefault();
		var c = customer();
		if ( showErrors( validate( c, true ) ) ) { setFeedback( t.fixErrors, 'error' ); return; }
		setFeedback( '' );
		setBusy( nodes.bookBtn, true, t.booking );
		post( 'ecohaat_book_order', payload( Object.assign( { nonce: cfg.nonce }, c ) ) )
			.then( function ( res ) {
				if ( ! res.success ) { setBusy( nodes.bookBtn, false ); handleError( res ); return; }
				if ( res.data.mode === 'checkout' && res.data.redirect ) {
					window.location.href = res.data.redirect;
					return;
				}
				setBusy( nodes.bookBtn, false );
				cfg.nonce = res.data.nonce || cfg.nonce;
				showSuccess( res.data );
			} )
			.catch( function () { setBusy( nodes.bookBtn, false ); setFeedback( t.genericError, 'error' ); } );
	}

	function toggleChrome( hidden ) {
		var chrome = root.querySelector( '.eh-tabs' );
		if ( chrome ) { chrome.hidden = hidden; }
		form.hidden = hidden;
		nodes.success.hidden = ! hidden;
	}

	function showSuccess( data ) {
		toggleChrome( true );
		el( 'success-meta' ).textContent = sprintf( t.orderMeta, local( data.orderNumber ), data.total );
		el( 'success-text' ).textContent = data.message;
		var wa = el( 'success-wa' );
		if ( cfg.whatsapp ) {
			wa.href = cfg.whatsapp + '?text=' + encodeURIComponent( sprintf( t.orderMessage, data.orderNumber ) );
		} else {
			wa.hidden = true;
		}
		if ( nodes.mbar ) { nodes.mbar.classList.remove( 'is-visible' ); }
		nodes.success.focus();
	}

	/* ---------- Product info pop-up ---------- */

	function openInfo( id ) {
		var p = null;
		cat().products.forEach( function ( x ) { if ( x.id === id ) { p = x; } } );
		if ( ! p || ! nodes.info ) { return; }
		var media = el( 'info-media', nodes.info );
		media.textContent = '';
		var img = make( 'img' );
		img.src = p.photo || cfg.placeholder;
		img.alt = p.photo ? p.name : '';
		media.appendChild( img );
		el( 'info-title', nodes.info ).textContent = p.name;
		el( 'info-price', nodes.info ).textContent = money( p.from.price ) + ' / ' + p.from.label;
		el( 'info-desc', nodes.info ).textContent = p.desc || '';
		el( 'info-details', nodes.info ).textContent = p.details || '';
		el( 'info-details', nodes.info ).hidden = ! p.details;
		if ( typeof nodes.info.showModal === 'function' ) {
			nodes.info.showModal();
		} else {
			nodes.info.setAttribute( 'open', '' );
		}
		document.documentElement.classList.add( 'eh-modal-open' );
	}

	function closeInfo() {
		if ( ! nodes.info ) { return; }
		if ( typeof nodes.info.close === 'function' ) { nodes.info.close(); } else { nodes.info.removeAttribute( 'open' ); }
	}

	if ( nodes.info ) {
		nodes.products.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.eh-pinfo' );
			if ( btn ) { openInfo( parseInt( btn.getAttribute( 'data-product' ), 10 ) ); }
		} );
		el( 'info-close', nodes.info ).addEventListener( 'click', closeInfo );
		// Click on the backdrop (outside the card) closes the pop-up.
		nodes.info.addEventListener( 'click', function ( e ) { if ( e.target === nodes.info ) { closeInfo(); } } );
		nodes.info.addEventListener( 'close', function () { document.documentElement.classList.remove( 'eh-modal-open' ); } );
	}

	/* ---------- Events ---------- */

	nodes.tabs.forEach( function ( tab, i ) {
		tab.addEventListener( 'click', function () { if ( state.cat !== i ) { selectCategory( i ); } } );
		tab.addEventListener( 'keydown', function ( e ) {
			var n = nodes.tabs.length;
			var next = null;
			if ( e.key === 'ArrowRight' ) { next = ( i + 1 ) % n; }
			if ( e.key === 'ArrowLeft' ) { next = ( i - 1 + n ) % n; }
			if ( e.key === 'Home' ) { next = 0; }
			if ( e.key === 'End' ) { next = n - 1; }
			if ( next !== null ) { e.preventDefault(); selectCategory( next, true ); }
		} );
	} );

	// A click on a product (even the pre-selected one) confirms it and folds step 1.
	nodes.products.addEventListener( 'click', function ( e ) {
		var label = e.target.closest( '.eh-product' );
		if ( ! label ) { return; }
		if ( label.querySelector( 'input' ).disabled ) { return; }
		// Selection itself happens in the change handler below.
		clearTimeout( state.foldTimer );
		state.foldTimer = setTimeout( function () { setOpen( nodes.accProduct, false ); }, 180 );
	} );

	form.addEventListener( 'change', function ( e ) {
		var target = e.target;
		if ( target.name === 'option' ) {
			state.option = parseInt( target.value, 10 );
			clampQty();
			update();
			afterSizeInteraction();
		} else if ( target.name === 'addons[]' ) {
			state.addons = Array.prototype.map.call( nodes.addons.querySelectorAll( 'input:checked' ), function ( i ) { return i.value; } );
			update();
		} else if ( target.name === 'zone' ) {
			state.zone = target.value;
			update();
		}
	} );
	// Keyboard selection of products (arrow keys fire change without click).
	nodes.products.addEventListener( 'change', function ( e ) {
		if ( e.target.name === 'product' && parseInt( e.target.value, 10 ) !== state.product ) {
			selectProduct( parseInt( e.target.value, 10 ) );
			var checked = nodes.products.querySelector( 'input:checked' );
			if ( checked ) { checked.focus(); }
		}
	} );

	el( 'qty-dec' ).addEventListener( 'click', function () { state.qty = Math.max( 1, state.qty - 1 ); clampQty(); update(); afterSizeInteraction(); } );
	el( 'qty-inc' ).addEventListener( 'click', function () { state.qty = state.qty + 1; clampQty(); update(); afterSizeInteraction(); } );
	nodes.qty.addEventListener( 'input', function () {
		var n = parseInt( ascii( nodes.qty.value ).replace( /\D/g, '' ), 10 );
		if ( n > 0 ) { state.qty = n; update(); }
	} );
	nodes.qty.addEventListener( 'change', afterSizeInteraction );
	nodes.qty.addEventListener( 'blur', function () { clampQty(); update(); } );
	nodes.qty.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'ArrowUp' ) { e.preventDefault(); el( 'qty-inc' ).click(); }
		if ( e.key === 'ArrowDown' ) { e.preventDefault(); el( 'qty-dec' ).click(); }
	} );

	FIELDS.forEach( function ( n ) {
		form.elements[ n ].addEventListener( 'input', function () {
			fieldError( n, '' );
			updateDetailsValue();
			refreshActions();
		} );
	} );

	if ( nodes.addBtn ) { nodes.addBtn.addEventListener( 'click', addToCart ); }

	// The hint under the inactive button opens the details step at the first missing field.
	nodes.fillHint.addEventListener( 'click', function () {
		openDetails( false );
		var c = customer();
		var target = ! PHONE.test( c.phone ) ? form.elements.phone : form.elements.details;
		target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		target.focus( { preventScroll: true } );
	} );
	form.addEventListener( 'submit', book );

	el( 'again' ).addEventListener( 'click', function () {
		toggleChrome( false );
		form.elements.details.value = '';
		form.elements.suggestions.value = '';
		setFeedback( '' );
		selectCategory( state.cat );
	} );

	// Mobile sticky total bar: visible while the confirm button is off-screen.
	if ( nodes.mbar && 'IntersectionObserver' in window ) {
		var actions = root.querySelector( '.eh-panel__body .eh-cta' );
		var actionsVisible = false;
		var toggleBar = function () {
			var show = ! actionsVisible && nodes.success.hidden;
			nodes.mbar.classList.toggle( 'is-visible', show );
			nodes.mbar.setAttribute( 'aria-hidden', show ? 'false' : 'true' );
		};
		new IntersectionObserver( function ( entries ) {
			actionsVisible = entries[ 0 ].isIntersecting;
			toggleBar();
		} ).observe( actions );
		nodes.mbar.querySelector( 'a' ).addEventListener( 'click', function ( e ) {
			e.preventDefault();
			openDetails( false );
			var target = formReady() ? nodes.bookBtn : ( PHONE.test( customer().phone ) ? form.elements.details : form.elements.phone );
			target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			if ( target !== nodes.bookBtn ) { target.focus( { preventScroll: true } ); }
		} );
	}

	root.classList.add( 'is-ready' );
	selectCategory( 0 );
} )();
