/**
 * Eco হাট BD — hero ordering panel.
 *
 * Flow: category tabs → 1. choose products (every product has its own − / +
 *       stepper, so any mix can be ordered) → 2. your details (accordion, opens
 *       after the first quantity change) → summary → confirm.
 *
 * Each product is ordered in its smallest in-stock pack (normally 1 kg).
 * Offers, free delivery and the bulk limit use the total weight of the order.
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

	// Review quotes on the hero image: show one at a time, rotate every 6 s.
	( function () {
		var box = document.querySelector( '[data-eh="reviews"]' );
		var quotes = box ? box.querySelectorAll( '.eh-review' ) : [];
		if ( quotes.length < 2 || ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) ) { return; }
		var i = 0;
		var paused = false;
		box.addEventListener( 'mouseenter', function () { paused = true; } );
		box.addEventListener( 'mouseleave', function () { paused = false; } );
		setInterval( function () {
			if ( paused || document.hidden ) { return; }
			quotes[ i ].hidden = true;
			i = ( i + 1 ) % quotes.length;
			quotes[ i ].hidden = false;
		}, 6000 );
	} )();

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
		accDetails: el( 'acc-details' ),
		detailsValue: el( 'details-value' ),
		weight: el( 'weight' ),
		summary: el( 'summary' ),
		summaryList: el( 'summary-list' ),
		total: el( 'total' ),
		nudge: el( 'nudge' ),
		bulkText: el( 'bulk-text' ),
		bulkLink: el( 'bulk-link' ),
		addBtn: el( 'add-to-cart' ),
		bookBtn: el( 'book' ),
		feedback: el( 'feedback' ),
		info: el( 'info' ),
		fillHint: el( 'fill-hint' ),
		bulkNote: el( 'bulk-note' ),
		fillHintText: el( 'fill-hint-text' ),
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
		qty: {},    // product id → number of packs.
		addons: {}, // product id → chosen add-on ids.
		zone: zoneInput ? zoneInput.value : '',
		quote: null,
		lastQuote: null,
		quoteError: false,
		busy: false,
		detailsTouched: false,
	};
	var rows = {}; // product id → DOM references of its row in the current tab.
	var fillHintDefault = nodes.fillHintText ? nodes.fillHintText.textContent : '';

	function cat() { return catalog[ state.cat ]; }

	// Every product across all tabs (a product can sit in more than one category).
	var products = [];
	var byId = {};
	catalog.forEach( function ( c ) {
		c.products.forEach( function ( p ) {
			if ( ! byId[ p.id ] ) { byId[ p.id ] = p; products.push( p ); }
		} );
	} );

	// The pack a product is ordered in: the lightest in-stock option (normally 1 kg).
	function unitOption( p ) {
		var best = null;
		p.options.forEach( function ( o ) {
			if ( ! o.inStock ) { return; }
			if ( ! best || ( o.weight > 0 && ( ! ( best.weight > 0 ) || o.weight < best.weight ) ) ) { best = o; }
		} );
		return best;
	}
	function qtyOf( id ) { return state.qty[ id ] || 0; }

	// Products with a quantity, in catalog order.
	function picks() {
		var list = [];
		products.forEach( function ( p ) {
			var o = unitOption( p );
			if ( o && qtyOf( p.id ) > 0 ) { list.push( { p: p, o: o, qty: qtyOf( p.id ) } ); }
		} );
		return list;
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
	nodes.accDetails.querySelector( '.eh-acc__head' ).addEventListener( 'click', function () {
		setOpen( nodes.accDetails, ! isOpen( nodes.accDetails ) );
		state.detailsTouched = true;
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
		rows = {};
		cat().products.forEach( function ( p ) {
			var o = unitOption( p );
			var item = make( 'div', 'eh-pitem' + ( o ? '' : ' is-disabled' ) );
			item.setAttribute( 'role', 'listitem' );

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

			var body = make( 'span', 'eh-pitem__body' );
			var head = make( 'span', 'eh-pitem__name' );
			head.appendChild( make( 'span', 'eh-product__name', p.name ) );
			var info = make( 'button', 'eh-pinfo' );
			info.type = 'button';
			info.setAttribute( 'data-product', p.id );
			info.setAttribute( 'aria-label', sprintf( t.aboutProduct, p.name ) );
			info.innerHTML = cfg.infoIcon; // Theme-generated SVG.
			head.appendChild( info );
			body.appendChild( head );

			var price = make( 'span', 'eh-product__price' );
			if ( ! o ) {
				price.textContent = t.outOfStock;
			} else {
				price.appendChild( make( 'b', '', money( o.price ) ) );
				price.appendChild( make( 'small', '', '/ ' + o.label ) );
			}
			body.appendChild( price );

			item.appendChild( thumb );
			item.appendChild( body );

			var ref = { item: item, option: o };
			if ( o ) {
				var stepper = make( 'span', 'eh-stepper eh-stepper--sm' );
				ref.dec = make( 'button', 'eh-stepper__btn' );
				ref.dec.type = 'button';
				ref.dec.setAttribute( 'data-step', '-1' );
				ref.dec.setAttribute( 'data-product', p.id );
				ref.dec.setAttribute( 'aria-label', sprintf( t.decrease, p.name ) );
				ref.dec.innerHTML = cfg.minusIcon; // Theme-generated SVG.
				ref.input = make( 'input', 'eh-stepper__input' );
				ref.input.type = 'text';
				ref.input.inputMode = 'numeric';
				ref.input.autocomplete = 'off';
				ref.input.setAttribute( 'data-product', p.id );
				ref.input.setAttribute( 'aria-label', sprintf( t.quantityOf, p.name ) + ' (' + o.label + ')' );
				ref.inc = make( 'button', 'eh-stepper__btn' );
				ref.inc.type = 'button';
				ref.inc.setAttribute( 'data-step', '1' );
				ref.inc.setAttribute( 'data-product', p.id );
				ref.inc.setAttribute( 'aria-label', sprintf( t.increase, p.name ) );
				ref.inc.innerHTML = cfg.plusIcon; // Theme-generated SVG.
				stepper.appendChild( ref.dec );
				stepper.appendChild( ref.input );
				stepper.appendChild( ref.inc );
				item.appendChild( stepper );
			}

			if ( o && p.addons && p.addons.length ) {
				ref.addons = make( 'div', 'eh-addons' );
				p.addons.forEach( function ( a ) {
					var label = make( 'label', 'eh-addon' );
					var input = make( 'input' );
					input.type = 'checkbox';
					input.name = 'addons[]';
					input.value = a.id;
					input.setAttribute( 'data-product', p.id );
					input.checked = ( state.addons[ p.id ] || [] ).indexOf( a.id ) !== -1;
					var text = make( 'span', 'eh-addon__text' );
					text.appendChild( make( 'span', 'eh-addon__label', a.label ) );
					text.appendChild( make( 'span', 'eh-addon__price' + ( a.price > 0 ? '' : ' is-free' ), a.price > 0 ? '+' + money( a.price ) + ' ' + ( a.mode === 'item' ? t.perItem : t.perOrder ) : t.free ) );
					label.appendChild( input );
					label.appendChild( text );
					ref.addons.appendChild( label );
				} );
				item.appendChild( ref.addons );
			}

			rows[ p.id ] = ref;
			nodes.products.appendChild( item );
		} );
		updateRows();
	}

	// Reflect quantities in the visible rows and the category tabs.
	function updateRows() {
		Object.keys( rows ).forEach( function ( id ) {
			var ref = rows[ id ];
			var o = ref.option;
			var q = qtyOf( id );
			ref.item.classList.toggle( 'is-active', q > 0 );
			if ( ! ref.input ) { return; }
			if ( document.activeElement !== ref.input ) { ref.input.value = local( q ); }
			ref.dec.disabled = q <= 0;
			ref.inc.disabled = q >= o.max;
			if ( ref.addons ) { ref.addons.hidden = q <= 0; }
		} );
		nodes.tabs.forEach( function ( tab, i ) {
			var count = 0;
			catalog[ i ].products.forEach( function ( p ) { if ( qtyOf( p.id ) > 0 ) { count++; } } );
			tab.classList.toggle( 'has-items', count > 0 );
			tab.setAttribute( 'data-count', count ? local( count ) : '' );
		} );
	}

	function setQty( id, n, keepInput ) {
		var p = byId[ id ];
		var o = p && unitOption( p );
		if ( ! o ) { return; }
		n = parseInt( n, 10 ) || 0;
		n = Math.max( 0, Math.min( o.max, n ) );
		if ( n > 0 ) {
			state.qty[ id ] = n;
		} else {
			delete state.qty[ id ];
		}
		if ( ! keepInput && rows[ id ] && rows[ id ].input ) { rows[ id ].input.value = local( n ); }
		updateRows();
		update();
		if ( n > 0 ) { afterSizeInteraction(); }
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
		nodes.summary.hidden = ! q;
		if ( ! q ) {
			nodes.total.textContent = '—';
			if ( nodes.mbarTotal ) { nodes.mbarTotal.textContent = '—'; }
			nodes.nudge.hidden = true;
			return;
		}
		q.lines.forEach( function ( l ) {
			row( l.product, money( l.subtotal ), 'is-item', l.option + ' × ' + local( l.quantity ) );
			l.addons.forEach( function ( a ) {
				row( '+ ' + a.label, a.amount > 0 ? money( a.amount ) : t.free, 'is-addon' );
			} );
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
		var hasItems = picks().length > 0;
		var ready = formReady();
		if ( nodes.addBtn ) { nodes.addBtn.disabled = bulk || state.busy || ! hasItems; }
		nodes.bookBtn.disabled = bulk || state.busy || ! ready || ! hasItems;
		nodes.bookBtn.setAttribute( 'aria-describedby', ready && hasItems ? '' : 'eh-fill-hint' );
		nodes.fillHint.hidden = ( ready && hasItems ) || bulk;
		if ( nodes.fillHintText ) { nodes.fillHintText.textContent = hasItems ? fillHintDefault : t.chooseFirst; }
	}

	function renderBulk( q ) {
		state.lastQuote = q;
		refreshActions();
		// No phone number set: the "Call us" button falls back to WhatsApp with the order listed.
		if ( q && q.isBulk && nodes.bulkLink && ! /^tel:/.test( nodes.bulkLink.getAttribute( 'href' ) ) && cfg.whatsapp ) {
			var list = q.lines.map( function ( l ) { return l.product + ' (' + l.option + ' × ' + local( l.quantity ) + ')'; } ).join( ', ' );
			nodes.bulkLink.href = cfg.whatsapp + '?text=' + encodeURIComponent( sprintf( t.quoteMessage, list ) );
		}
	}

	/* ---------- Pricing ---------- */

	// Instant estimate mirroring inc/pricing.php; replaced by the server quote.
	function estimate() {
		var chosen = picks();
		if ( ! chosen.length ) { return null; }
		var lines = [];
		var subtotal = 0;
		var addonsTotal = 0;
		var weight = 0;
		var units = 0;
		var regularGap = 0;
		chosen.forEach( function ( x ) {
			var qty = x.qty;
			var perItem = 0;
			var perOrder = 0;
			var addons = [];
			var ids = state.addons[ x.p.id ] || [];
			( x.p.addons || [] ).forEach( function ( a ) {
				if ( ids.indexOf( a.id ) === -1 ) { return; }
				if ( a.mode === 'item' ) { perItem += a.price; } else { perOrder += a.price; }
				addons.push( { id: a.id, label: a.label, price: a.price, mode: a.mode, amount: a.mode === 'item' ? a.price * qty : a.price } );
			} );
			var line = {
				productId: x.p.id,
				variationId: x.p.type === 'variable' ? x.o.id : 0,
				product: x.p.name,
				option: x.o.label,
				quantity: qty,
				unitPrice: x.o.price,
				regularPrice: x.o.regular,
				subtotal: x.o.price * qty,
				addons: addons,
				addonsTotal: perItem * qty + perOrder,
				weightKg: x.o.weight * qty,
			};
			lines.push( line );
			subtotal += line.subtotal;
			addonsTotal += line.addonsTotal;
			weight += line.weightKg;
			units += qty;
			regularGap += Math.max( 0, ( x.o.regular - x.o.price ) * qty );
		} );
		var tier = tierFor( weight );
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
			lines: lines,
			quantity: units,
			subtotal: subtotal,
			addonsTotal: addonsTotal,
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
			savings: regularGap + discount + ( free ? deliveryRegular : 0 ),
			weightKg: weight,
			isBulk: bulkKg > 0 && weight > bulkKg + 1e-9,
			total: subtotal + addonsTotal - discount + delivery,
		};
	}

	function payload( extra ) {
		var data = new URLSearchParams();
		picks().forEach( function ( x, i ) {
			var key = 'items[' + i + ']';
			data.append( key + '[product_id]', x.p.id );
			data.append( key + '[variation_id]', x.p.type === 'variable' ? x.o.id : 0 );
			data.append( key + '[quantity]', x.qty );
			( state.addons[ x.p.id ] || [] ).forEach( function ( id ) { data.append( key + '[addons][]', id ); } );
		} );
		data.append( 'zone', state.zone );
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

	// "Total 3 kg · ৳1,773" beside the delivery pill: products after discount, before delivery.
	// At the bulk limit it also shows the "get a quotation — call us" notice.
	function showPicked( q ) {
		nodes.weight.hidden = ! q;
		if ( nodes.bulkNote ) {
			// One yellow banner: at the limit it offers a quotation; above it, it explains why ordering is paused.
			var over = !! ( q && q.isBulk );
			nodes.bulkNote.hidden = ! ( q && bulkKg > 0 && q.weightKg >= bulkKg - 1e-9 );
			nodes.bulkNote.classList.toggle( 'is-over', over );
			nodes.bulkText.textContent = nodes.bulkNote.getAttribute( over ? 'data-over' : 'data-near' );
		}
		if ( ! q ) { nodes.weight.textContent = ''; return; }
		var amount = q.subtotal + q.addonsTotal - q.discount;
		nodes.weight.textContent = ( q.weightKg ? sprintf( t.totalWeight, kg( q.weightKg ) ) + ' · ' : '' ) + money( amount );
	}

	function update() {
		var est = estimate();
		state.quote = null;
		renderSummary( est, !! est );
		renderBulk( est );
		showPicked( est );
		clearTimeout( quoteTimer );
		if ( ! est ) {
			quoteSeq++; // Ignore any quote still in flight.
			if ( quoteCtrl ) { quoteCtrl.abort(); }
			return;
		}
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
					if ( state.quoteError ) { state.quoteError = false; setFeedback( '' ); }
					state.quote = res.data;
					renderSummary( res.data, false );
					renderBulk( res.data );
					showPicked( res.data );
				} else {
					renderSummary( estimate(), false );
					state.quoteError = true;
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
		renderProducts();
	}

	// After the first quantity change, reveal "Your details".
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
		var p = byId[ id ];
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

	// Steppers inside the product rows.
	nodes.products.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-step]' );
		if ( ! btn || btn.disabled ) { return; }
		var id = btn.getAttribute( 'data-product' );
		setQty( id, qtyOf( id ) + parseInt( btn.getAttribute( 'data-step' ), 10 ) );
	} );
	nodes.products.addEventListener( 'input', function ( e ) {
		if ( ! e.target.classList.contains( 'eh-stepper__input' ) ) { return; }
		var digits = ascii( e.target.value ).replace( /\D/g, '' );
		if ( digits !== '' ) { setQty( e.target.getAttribute( 'data-product' ), parseInt( digits, 10 ), true ); }
	} );
	nodes.products.addEventListener( 'focusout', function ( e ) {
		if ( ! e.target.classList.contains( 'eh-stepper__input' ) ) { return; }
		var id = e.target.getAttribute( 'data-product' );
		e.target.value = local( qtyOf( id ) );
		updateRows();
	} );
	nodes.products.addEventListener( 'keydown', function ( e ) {
		if ( ! e.target.classList.contains( 'eh-stepper__input' ) ) { return; }
		var id = e.target.getAttribute( 'data-product' );
		if ( e.key === 'ArrowUp' ) { e.preventDefault(); setQty( id, qtyOf( id ) + 1 ); }
		if ( e.key === 'ArrowDown' ) { e.preventDefault(); setQty( id, qtyOf( id ) - 1 ); }
		if ( e.key === 'Enter' ) { e.preventDefault(); e.target.blur(); }
	} );

	form.addEventListener( 'change', function ( e ) {
		var target = e.target;
		if ( target.name === 'addons[]' ) {
			var id = target.getAttribute( 'data-product' );
			state.addons[ id ] = Array.prototype.map.call( rows[ id ].addons.querySelectorAll( 'input:checked' ), function ( i ) { return i.value; } );
			update();
		} else if ( target.name === 'zone' ) {
			state.zone = target.value;
			update();
		}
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
	function focusProducts() {
		var first = nodes.products.querySelector( '[data-step="1"]:not(:disabled)' );
		nodes.products.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		if ( first ) { first.focus( { preventScroll: true } ); }
	}

	nodes.fillHint.addEventListener( 'click', function () {
		if ( ! picks().length ) { focusProducts(); return; }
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
		state.qty = {};
		state.addons = {};
		selectCategory( state.cat );
		update();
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
			if ( ! picks().length ) { focusProducts(); return; }
			openDetails( false );
			var target = formReady() ? nodes.bookBtn : ( PHONE.test( customer().phone ) ? form.elements.details : form.elements.phone );
			target.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			if ( target !== nodes.bookBtn ) { target.focus( { preventScroll: true } ); }
		} );
	}

	root.classList.add( 'is-ready' );
	selectCategory( 0 );
	update();
} )();
