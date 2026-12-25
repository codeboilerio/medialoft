/**
 * Medialoft folder tree.
 *
 * One tree component, three hosts:
 * - media: every media window and the Media Library grid view (a pane inside wp.media's AttachmentsBrowser);
 * - list: the Media Library list view (and list screens an add-on turns on), a pane beside the table;
 * - upload: Media → Add New, a folder select for new uploads.
 *
 * Add-ons extend it through window.medialoft.ext (menu items, header controls, folder order, visibility).
 */
( function () {
	'use strict';

	var cfg = window.medialoftConfig || {};
	var i18n = window.wp && window.wp.i18n;
	var __ = i18n ? i18n.__ : function ( s ) { return s; };
	var _n = i18n ? i18n._n : function ( s, p, n ) { return 1 === n ? s : p; };
	var sprintf = i18n ? i18n.sprintf : function ( s ) { return s; };
	var apiFetch = window.wp && window.wp.apiFetch;

	var NONE = -1;
	var DRAG_ITEMS = 'application/x-medialoft-items';
	var DRAG_FOLDER = 'application/x-medialoft-folder';

	var ext = {
		menu: [], // function ( folder, tree ) => [ { label, run } ]
		header: [], // function ( tree, el ) adds controls above the tree
		sort: null, // function ( a, b, tree ) comparator for sibling folders
		visible: [], // function ( folder, tree ) => false hides the folder (and keeps its matching children)
		row: [], // function ( folder, rowEl, tree )
		select: [], // function ( id, tree )
	};

	var dragPayload = null;
	var uploadFolder = null;

	function el( tag, attrs, children ) {
		var e = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				e.textContent = attrs[ k ];
			} else if ( 'className' === k ) {
				e.className = attrs[ k ];
			} else if ( null !== attrs[ k ] && undefined !== attrs[ k ] && false !== attrs[ k ] ) {
				e.setAttribute( k, true === attrs[ k ] ? '' : attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				e.appendChild( 'string' === typeof c ? document.createTextNode( c ) : c );
			}
		} );
		return e;
	}

	/**
	 * Kit confirm dialog (a native <dialog>: focus stays inside, Escape cancels, focus returns where it was).
	 * Resolves true for the confirm button, false otherwise.
	 */
	function confirmDialog( title, text, okLabel, returnTo ) {
		return new Promise( function ( resolve ) {
			var back = returnTo || document.activeElement;
			var hid = 'medialoft-dlg-' + Date.now();
			var ok = el( 'button', { type: 'button', className: 'cb-btn cb-btn--danger', text: okLabel } );
			var cancel = el( 'button', { type: 'button', className: 'cb-btn cb-btn--secondary', text: __( 'Cancel', 'medialoft' ) } );
			var dlg = el( 'dialog', { className: 'cb cb-dialog cb-modal medialoft-dialog', 'data-theme': 'light', 'aria-labelledby': hid }, [
				el( 'div', { className: 'cb-dialog__box' }, [
					el( 'div', { className: 'cb-dialog__head' }, [ el( 'h2', { className: 'cb-h2', id: hid, text: title } ) ] ),
					el( 'div', { className: 'cb-dialog__body' }, [ el( 'p', { text: text } ) ] ),
					el( 'div', { className: 'cb-dialog__foot' }, [ cancel, ok ] ),
				] ),
			] );
			var answer = false;
			var done = function () {
				dlg.remove();
				if ( back && back.focus && document.body.contains( back ) ) {
					back.focus();
				}
				resolve( answer );
			};
			ok.addEventListener( 'click', function () {
				answer = true;
				dlg.close();
			} );
			cancel.addEventListener( 'click', function () {
				dlg.close();
			} );
			dlg.addEventListener( 'close', done );
			document.body.appendChild( dlg );
			if ( dlg.showModal ) {
				dlg.showModal();
				cancel.focus();
			} else {
				// eslint-disable-next-line no-alert
				answer = window.confirm( text );
				done();
			}
		} );
	}

	function icon( name, color ) {
		var paths = {
			folder: 'M3 6.5A1.5 1.5 0 0 1 4.5 5h4.4l1.8 2h8.8A1.5 1.5 0 0 1 21 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5z',
			all: 'M4 5h7v6H4zM13 5h7v6h-7zM4 13h7v6H4zM13 13h7v6h-7z',
			none: 'M4 6h16v12H4zM8 10h8M8 14h5',
			chevron: 'M9 6l6 6-6 6',
			more: 'M6 12h.01M12 12h.01M18 12h.01',
			plus: 'M12 5v14M5 12h14',
		};
		var fill = 'folder' === name || 'all' === name;
		var svg = document.createElementNS( 'http://www.w3.org/2000/svg', 'svg' );
		svg.setAttribute( 'viewBox', '0 0 24 24' );
		svg.setAttribute( 'aria-hidden', 'true' );
		svg.setAttribute( 'focusable', 'false' );
		svg.setAttribute( 'class', 'medialoft-i medialoft-i--' + name );
		var p = document.createElementNS( 'http://www.w3.org/2000/svg', 'path' );
		p.setAttribute( 'd', paths[ name ] );
		if ( fill ) {
			p.setAttribute( 'fill', color || 'currentColor' );
		} else {
			p.setAttribute( 'fill', 'none' );
			p.setAttribute( 'stroke', 'currentColor' );
			p.setAttribute( 'stroke-width', 'more' === name ? '3' : '2' );
			p.setAttribute( 'stroke-linecap', 'round' );
			p.setAttribute( 'stroke-linejoin', 'round' );
		}
		svg.appendChild( p );
		return svg;
	}

	function storageGet( key, fallback ) {
		try {
			var v = window.localStorage.getItem( 'medialoft:' + key );
			return null === v ? fallback : JSON.parse( v );
		} catch ( e ) {
			return fallback;
		}
	}

	function storageSet( key, value ) {
		try {
			window.localStorage.setItem( 'medialoft:' + key, JSON.stringify( value ) );
		} catch ( e ) {}
	}

	function errorText( err ) {
		return ( err && err.message ) || __( 'Something went wrong. Try again.', 'medialoft' );
	}

	/* ---------------------------------------------------------------- store */

	var stores = {};

	function Store( context ) {
		this.context = context;
		this.folders = [];
		this.totals = { all: 0, none: 0 };
		this.loaded = false;
		this.listeners = [];
		this.pending = null;
	}

	Store.prototype.on = function ( fn ) {
		this.listeners.push( fn );
	};

	Store.prototype.emit = function () {
		var self = this;
		this.listeners.forEach( function ( fn ) {
			fn( self );
		} );
	};

	Store.prototype.path = function ( p, extra ) {
		var q = 'context=' + encodeURIComponent( this.context ) + ( extra ? '&' + extra : '' );
		return '/medialoft/v1' + p + ( -1 === p.indexOf( '?' ) ? '?' : '&' ) + q;
	};

	Store.prototype.load = function () {
		var self = this;
		if ( this.pending ) {
			return this.pending;
		}
		this.pending = apiFetch( { path: this.path( '/folders' ) } )
			.then( function ( data ) {
				self.folders = data.folders || [];
				self.totals = data.totals || { all: 0, none: 0 };
				self.loaded = true;
				self.pending = null;
				self.emit();
				return self;
			} )
			.catch( function ( e ) {
				self.pending = null;
				throw e;
			} );
		return this.pending;
	};

	Store.prototype.get = function ( id ) {
		for ( var i = 0; i < this.folders.length; i++ ) {
			if ( this.folders[ i ].id === id ) {
				return this.folders[ i ];
			}
		}
		return null;
	};

	Store.prototype.children = function ( parent ) {
		var self = this;
		return this.folders.filter( function ( f ) {
			if ( f.parent === parent ) {
				return true;
			}
			// A folder whose parent is not visible to this user sits at the top.
			return 0 === parent && f.parent && ! self.get( f.parent );
		} );
	};

	Store.prototype.isInside = function ( id, ancestor ) {
		var f = this.get( id );
		var guard = 0;
		while ( f && f.parent && guard++ < 500 ) {
			if ( f.parent === ancestor ) {
				return true;
			}
			f = this.get( f.parent );
		}
		return false;
	};

	Store.prototype.request = function ( opts ) {
		var self = this;
		return apiFetch( opts ).then( function ( r ) {
			return self.load().then( function () {
				broadcast( self.context );
				return r;
			} );
		} );
	};

	Store.prototype.create = function ( name, parent ) {
		return this.request( { path: this.path( '/folders' ), method: 'POST', data: { name: name, parent: parent || 0 } } );
	};

	Store.prototype.update = function ( id, data ) {
		return this.request( { path: this.path( '/folders/' + id ), method: 'POST', data: data } );
	};

	Store.prototype.remove = function ( id ) {
		return this.request( { path: this.path( '/folders/' + id ), method: 'DELETE' } );
	};

	Store.prototype.move = function ( ids, folder ) {
		var self = this;
		return this.request( { path: this.path( '/move' ), method: 'POST', data: { ids: ids, folder: folder > 0 ? folder : 0 } } ).then( function ( r ) {
			moved( self.context, ids, folder );
			return r;
		} );
	};

	function store( context ) {
		if ( ! stores[ context ] ) {
			stores[ context ] = new Store( context );
		}
		return stores[ context ];
	}

	/* Listeners for "items moved" and "folders changed", so hosts can refresh their lists. */
	var movedListeners = [];
	var changedListeners = [];

	function moved( context, ids, folder ) {
		movedListeners.forEach( function ( fn ) {
			fn( context, ids, folder );
		} );
	}

	function broadcast( context ) {
		changedListeners.forEach( function ( fn ) {
			fn( context );
		} );
	}

	/* ----------------------------------------------------------------- tree */

	var treeCount = 0;

	/**
	 * Folder tree.
	 *
	 * @param {HTMLElement} root  Container.
	 * @param {Object}      opts  context, current (null = all, -1 = none, id), onSelect( id ), host.
	 */
	function Tree( root, opts ) {
		this.root = root;
		this.opts = opts || {};
		this.context = this.opts.context || 'attachment';
		this.isMedia = 'attachment' === this.context;
		this.store = store( this.context );
		this.current = undefined === this.opts.current ? null : this.opts.current;
		this.uid = 'medialoft-' + ++treeCount;
		this.open = storageGet( 'open:' + this.context, {} ) || {};
		this.focusId = null;
		this.editing = null; // { id } rename, { parent } new folder
		this.menuEl = null;
		this.build();
		var self = this;
		this.store.on( function () {
			if ( null !== self.current && NONE !== self.current && ! self.store.get( self.current ) ) {
				self.select( null );
			}
			self.render();
		} );
		if ( this.store.loaded ) {
			this.render();
		} else {
			this.store.load().catch( function ( e ) {
				self.say( errorText( e ) );
			} );
		}
	}

	Tree.prototype.build = function () {
		var self = this;
		this.root.classList.add( 'medialoft-tree', 'cb' );
		this.root.setAttribute( 'data-theme', 'light' );
		this.root.innerHTML = '';

		var title = el( 'h2', { className: 'medialoft-tree__title', id: this.uid + '-title', text: __( 'Folders', 'medialoft' ) } );
		var head = el( 'div', { className: 'medialoft-tree__head' }, [ title ] );
		if ( cfg.canManage ) {
			this.newBtn = el( 'button', { type: 'button', className: 'cb-btn cb-btn--secondary cb-btn--sm medialoft-tree__new' }, [ icon( 'plus' ), __( 'New folder', 'medialoft' ) ] );
			this.newBtn.addEventListener( 'click', function () {
				var parent = self.current > 0 ? self.current : 0;
				if ( parent ) {
					self.open[ parent ] = true;
					self.saveOpen();
				}
				self.editing = { parent: parent };
				self.render();
			} );
			head.appendChild( this.newBtn );
		}
		this.extra = el( 'div', { className: 'medialoft-tree__extra' } );
		this.list = el( 'ul', { className: 'medialoft-tree__list', role: 'tree', 'aria-labelledby': this.uid + '-title' } );
		this.msg = el( 'p', { className: 'medialoft-tree__msg', role: 'status', 'aria-live': 'polite' } );
		this.root.appendChild( head );
		this.root.appendChild( this.extra );
		this.root.appendChild( this.list );
		this.root.appendChild( this.msg );
		if ( cfg.canManage ) {
			this.root.appendChild( el( 'p', { className: 'medialoft-tree__hint', text: this.isMedia ? __( 'Drag files onto a folder to move them.', 'medialoft' ) : __( 'Drag items onto a folder to move them.', 'medialoft' ) } ) );
		}

		ext.header.forEach( function ( fn ) {
			fn( self, self.extra );
		} );

		this.list.addEventListener( 'keydown', function ( e ) {
			self.key( e );
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( self.menuEl && ! self.menuEl.contains( e.target ) && ! e.target.closest( '.medialoft-row__more' ) ) {
				self.closeMenu();
			}
		} );
	};

	Tree.prototype.say = function ( text ) {
		var m = this.msg;
		m.textContent = text || '';
		clearTimeout( this.sayTimer );
		if ( text ) {
			this.sayTimer = setTimeout( function () {
				m.textContent = '';
			}, 6000 );
		}
	};

	Tree.prototype.saveOpen = function () {
		storageSet( 'open:' + this.context, this.open );
	};

	Tree.prototype.sorted = function ( list ) {
		var self = this;
		var copy = list.slice();
		if ( ext.sort ) {
			copy.sort( function ( a, b ) {
				return ext.sort( a, b, self );
			} );
		}
		return copy;
	};

	Tree.prototype.isVisible = function ( f ) {
		var self = this;
		return ext.visible.every( function ( fn ) {
			return false !== fn( f, self );
		} );
	};

	Tree.prototype.hasVisibleDescendant = function ( id ) {
		var self = this;
		return this.store.children( id ).some( function ( c ) {
			return self.isVisible( c ) || self.hasVisibleDescendant( c.id );
		} );
	};

	/** True while an add-on filter (search) is narrowing the tree: then everything that matches is shown open. */
	Tree.prototype.filtering = function () {
		return !! this.filterActive;
	};

	Tree.prototype.render = function () {
		var self = this;
		var list = this.list;
		var hadFocus = list.contains( document.activeElement ) && ! document.activeElement.matches( 'input' );
		list.innerHTML = '';
		var t = this.store.totals;

		list.appendChild( this.special( 'all', null, this.isMedia ? __( 'All files', 'medialoft' ) : __( 'All items', 'medialoft' ), t.all ) );
		list.appendChild( this.special( 'none', NONE, __( 'Uncategorised', 'medialoft' ), t.none ) );

		var walk = function ( parent, depth ) {
			var kids = self.sorted( self.store.children( parent ) );
			if ( self.editing && undefined !== self.editing.parent && self.editing.parent === parent ) {
				list.appendChild( self.editorRow( depth, '', function ( name ) {
					return self.store.create( name, parent ).then( function ( row ) {
						self.say( sprintf( __( 'Folder "%s" created.', 'medialoft' ), row.name ) );
						return row;
					} );
				} ) );
			}
			kids.forEach( function ( f, i ) {
				var shown = self.isVisible( f );
				var below = self.hasVisibleDescendant( f.id );
				if ( ! shown && ! below ) {
					return;
				}
				var open = self.filtering() ? below : !! self.open[ f.id ];
				if ( self.editing && self.editing.id === f.id ) {
					list.appendChild( self.editorRow( depth, f.name, function ( name ) {
						return self.store.update( f.id, { name: name } ).then( function ( row ) {
							self.say( __( 'Folder renamed.', 'medialoft' ) );
							return row;
						} );
					} ) );
				} else {
					list.appendChild( self.row( f, depth, i + 1, kids.length, self.store.children( f.id ).length > 0, open ) );
				}
				if ( open || ( self.editing && self.editing.parent === f.id ) ) {
					walk( f.id, depth + 1 );
				}
			} );
		};
		walk( 0, 1 );

		if ( ! this.store.folders.length && ! this.editing ) {
			list.appendChild( el( 'li', { className: 'medialoft-tree__empty', role: 'none', text: cfg.canManage ? __( 'No folders yet. Use "New folder" to make one.', 'medialoft' ) : __( 'No folders yet.', 'medialoft' ) } ) );
		}

		// Roving tabindex: the current folder, or "All files".
		var rows = this.rows();
		var target = null;
		rows.forEach( function ( r ) {
			r.setAttribute( 'tabindex', '-1' );
			if ( String( self.focusId === null ? self.keyOf( self.current ) : self.focusId ) === r.dataset.key ) {
				target = r;
			}
		} );
		target = target || rows[ 0 ];
		if ( target ) {
			target.setAttribute( 'tabindex', '0' );
			if ( hadFocus || ( this.refocus && ! this.editing ) ) {
				target.focus();
			}
		}
		if ( ! this.editing ) {
			this.refocus = false;
		}
		var input = list.querySelector( 'input' );
		if ( input ) {
			input.focus();
			input.select();
		}
	};

	Tree.prototype.countLabel = function ( n ) {
		return this.isMedia ? sprintf( _n( '%d file', '%d files', n, 'medialoft' ), n ) : sprintf( _n( '%d item', '%d items', n, 'medialoft' ), n );
	};

	Tree.prototype.keyOf = function ( id ) {
		return null === id ? 'all' : String( id );
	};

	Tree.prototype.rows = function () {
		return Array.prototype.slice.call( this.list.querySelectorAll( '[role="treeitem"]' ) );
	};

	Tree.prototype.special = function ( kind, id, label, count ) {
		var self = this;
		var selected = this.current === id;
		var li = el( 'li', {
			className: 'medialoft-row medialoft-row--' + kind + ( selected ? ' is-current' : '' ),
			role: 'treeitem',
			'aria-level': '1',
			'aria-selected': selected ? 'true' : 'false',
			'data-key': this.keyOf( id ),
		} );
		var label_ = el( 'span', { className: 'medialoft-row__name', text: label } );
		var c = el( 'span', { className: 'medialoft-row__count', text: String( count ) } );
		c.setAttribute( 'aria-label', this.countLabel( count ) );
		li.appendChild( el( 'div', { className: 'medialoft-row__toggle-space', 'aria-hidden': 'true' } ) );
		li.appendChild( icon( 'all' === kind ? 'all' : 'none' ) );
		li.appendChild( label_ );
		li.appendChild( c );
		li.addEventListener( 'click', function () {
			self.select( id );
		} );
		this.dropTarget( li, id );
		return li;
	};

	Tree.prototype.row = function ( f, depth, pos, size, hasKids, open ) {
		var self = this;
		var selected = this.current === f.id;
		var li = el( 'li', {
			className: 'medialoft-row' + ( selected ? ' is-current' : '' ),
			role: 'treeitem',
			'aria-level': String( depth ),
			'aria-posinset': String( pos ),
			'aria-setsize': String( size ),
			'aria-selected': selected ? 'true' : 'false',
			'aria-expanded': hasKids ? ( open ? 'true' : 'false' ) : null,
			'data-key': String( f.id ),
			draggable: cfg.canManage ? 'true' : null,
		} );
		li.style.setProperty( '--medialoft-depth', String( depth - 1 ) );
		var toggle = el( 'div', { className: 'medialoft-row__toggle' + ( hasKids ? '' : ' is-leaf' ), 'aria-hidden': 'true' }, hasKids ? [ icon( 'chevron' ) ] : [] );
		toggle.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			if ( hasKids ) {
				self.toggle( f.id );
			}
		} );
		li.appendChild( toggle );
		li.appendChild( icon( 'folder', f.color || null ) );
		li.appendChild( el( 'span', { className: 'medialoft-row__name', text: f.name, title: f.name } ) );
		var count = el( 'span', { className: 'medialoft-row__count', text: String( f.count ) } );
		count.setAttribute( 'aria-label', this.countLabel( f.count ) );
		li.appendChild( count );
		var more = el( 'button', { type: 'button', className: 'medialoft-row__more', tabindex: '-1', 'aria-haspopup': 'menu', 'aria-label': sprintf( __( 'Actions for %s', 'medialoft' ), f.name ) }, [ icon( 'more' ) ] );
		more.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			self.openMenu( f, more );
		} );
		li.appendChild( more );
		li.addEventListener( 'click', function () {
			self.select( f.id );
		} );
		li.addEventListener( 'dblclick', function () {
			if ( hasKids ) {
				self.toggle( f.id );
			}
		} );
		li.addEventListener( 'contextmenu', function ( e ) {
			e.preventDefault();
			self.openMenu( f, more );
		} );
		if ( cfg.canManage ) {
			li.addEventListener( 'dragstart', function ( e ) {
				dragPayload = { type: 'folder', id: f.id, context: self.context };
				document.body.classList.add( 'medialoft-dragging' );
				e.dataTransfer.effectAllowed = 'move';
				e.dataTransfer.setData( DRAG_FOLDER, String( f.id ) );
				e.dataTransfer.setData( 'text/plain', f.name );
			} );
			li.addEventListener( 'dragend', function () {
				dragPayload = null;
			} );
		}
		this.dropTarget( li, f.id );
		ext.row.forEach( function ( fn ) {
			fn( f, li, self );
		} );
		return li;
	};

	Tree.prototype.editorRow = function ( depth, value, save ) {
		var self = this;
		var li = el( 'li', { className: 'medialoft-row medialoft-row--edit', role: 'none' } );
		li.style.setProperty( '--medialoft-depth', String( depth - 1 ) );
		var label = value ? __( 'Folder name', 'medialoft' ) : __( 'New folder name', 'medialoft' );
		var input = el( 'input', { type: 'text', className: 'cb-input medialoft-row__input', value: value, maxlength: '120', 'aria-label': label, placeholder: label, autocomplete: 'off', spellcheck: 'false' } );
		var done = false;
		var finish = function ( keep ) {
			if ( done ) {
				return;
			}
			var name = input.value.trim();
			if ( ! keep || '' === name || name === value ) {
				done = true;
				self.editing = null;
				self.refocus = true;
				self.render();
				return;
			}
			done = true;
			input.disabled = true;
			save( name )
				.then( function ( row ) {
					self.editing = null;
					if ( row && row.id ) {
						self.focusId = String( row.id );
					}
					self.refocus = true;
					self.render();
				} )
				.catch( function ( e ) {
					done = false;
					input.disabled = false;
					self.say( errorText( e ) );
					input.focus();
				} );
		};
		input.addEventListener( 'keydown', function ( e ) {
			e.stopPropagation();
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				finish( true );
			} else if ( 'Escape' === e.key ) {
				e.preventDefault();
				finish( false );
			}
		} );
		input.addEventListener( 'blur', function () {
			finish( true );
		} );
		li.appendChild( el( 'div', { className: 'medialoft-row__toggle-space', 'aria-hidden': 'true' } ) );
		li.appendChild( icon( 'folder' ) );
		li.appendChild( input );
		return li;
	};

	Tree.prototype.toggle = function ( id, force ) {
		this.open[ id ] = undefined === force ? ! this.open[ id ] : force;
		this.focusId = String( id );
		this.saveOpen();
		this.render();
	};

	Tree.prototype.select = function ( id ) {
		var self = this;
		this.current = id;
		this.focusId = null;
		if ( id > 0 ) {
			// Open the path to it.
			var f = this.store.get( id );
			while ( f && f.parent ) {
				this.open[ f.parent ] = true;
				f = this.store.get( f.parent );
			}
		}
		this.render();
		if ( this.opts.onSelect ) {
			this.opts.onSelect( id );
		}
		ext.select.forEach( function ( fn ) {
			fn( id, self );
		} );
	};

	Tree.prototype.key = function ( e ) {
		if ( e.target.matches( 'input, button.medialoft-row__more' ) && 'Escape' !== e.key ) {
			return;
		}
		var rows = this.rows();
		var row = e.target.closest( '[role="treeitem"]' );
		var i = rows.indexOf( row );
		if ( i < 0 ) {
			return;
		}
		var id = 'all' === row.dataset.key ? null : parseInt( row.dataset.key, 10 );
		var f = id > 0 ? this.store.get( id ) : null;
		var go = function ( r ) {
			if ( r ) {
				rows.forEach( function ( x ) {
					x.setAttribute( 'tabindex', '-1' );
				} );
				r.setAttribute( 'tabindex', '0' );
				r.focus();
			}
		};
		switch ( e.key ) {
			case 'ArrowDown':
				go( rows[ i + 1 ] );
				break;
			case 'ArrowUp':
				go( rows[ i - 1 ] );
				break;
			case 'Home':
				go( rows[ 0 ] );
				break;
			case 'End':
				go( rows[ rows.length - 1 ] );
				break;
			case 'ArrowRight':
				if ( 'false' === row.getAttribute( 'aria-expanded' ) ) {
					this.focusId = row.dataset.key;
					this.toggle( id, true );
					this.rows().filter( function ( r ) {
						return r.dataset.key === String( id );
					} )[ 0 ].focus();
				} else if ( 'true' === row.getAttribute( 'aria-expanded' ) ) {
					go( rows[ i + 1 ] );
				}
				break;
			case 'ArrowLeft':
				if ( 'true' === row.getAttribute( 'aria-expanded' ) ) {
					this.toggle( id, false );
					this.rows().filter( function ( r ) {
						return r.dataset.key === String( id );
					} )[ 0 ].focus();
				} else if ( f && f.parent ) {
					go(
						rows.filter( function ( r ) {
							return r.dataset.key === String( f.parent );
						} )[ 0 ]
					);
				}
				break;
			case 'Enter':
			case ' ':
				this.focusId = row.dataset.key;
				this.select( 'none' === row.dataset.key ? NONE : id );
				this.rows().filter( function ( r ) {
					return r.dataset.key === row.dataset.key;
				} )[ 0 ].focus();
				break;
			case 'F2':
				if ( f && cfg.canManage ) {
					this.editing = { id: f.id };
					this.render();
				}
				break;
			case 'Delete':
				if ( f && cfg.canManage ) {
					this.confirmDelete( f );
				}
				break;
			case 'ContextMenu':
				if ( f ) {
					this.openMenu( f, row.querySelector( '.medialoft-row__more' ) );
				}
				break;
			default:
				if ( 'F10' === e.key && e.shiftKey && f ) {
					this.openMenu( f, row.querySelector( '.medialoft-row__more' ) );
					break;
				}
				return;
		}
		e.preventDefault();
	};

	Tree.prototype.menuItems = function ( f ) {
		var self = this;
		var items = [];
		if ( cfg.canManage ) {
			items.push( {
				label: __( 'New subfolder', 'medialoft' ),
				run: function () {
					self.open[ f.id ] = true;
					self.saveOpen();
					self.editing = { parent: f.id };
					self.render();
				},
			} );
			items.push( {
				label: __( 'Rename', 'medialoft' ),
				run: function () {
					self.editing = { id: f.id };
					self.render();
				},
			} );
			if ( f.parent ) {
				items.push( {
					label: __( 'Move to top level', 'medialoft' ),
					run: function () {
						self.store.update( f.id, { parent: 0 } ).catch( function ( e ) {
							self.say( errorText( e ) );
						} );
					},
				} );
			}
		}
		ext.menu.forEach( function ( fn ) {
			items = items.concat( fn( f, self ) || [] );
		} );
		if ( cfg.canManage ) {
			items.push( {
				label: __( 'Delete', 'medialoft' ),
				danger: true,
				run: function () {
					self.confirmDelete( f );
				},
			} );
		}
		return items;
	};

	Tree.prototype.openMenu = function ( f, anchor ) {
		var self = this;
		this.closeMenu();
		var items = this.menuItems( f );
		if ( ! items.length ) {
			return;
		}
		var menu = el( 'div', { className: 'cb cb-menu medialoft-menu', 'data-theme': 'light', role: 'menu', 'aria-label': sprintf( __( 'Actions for %s', 'medialoft' ), f.name ) } );
		items.forEach( function ( it ) {
			var b = el( 'button', { type: 'button', role: 'menuitem', tabindex: '-1', className: 'cb-menu__item' + ( it.danger ? ' cb-menu__item--danger' : '' ), text: it.label } );
			b.addEventListener( 'click', function () {
				self.closeMenu();
				it.run();
			} );
			menu.appendChild( b );
		} );
		menu.addEventListener( 'keydown', function ( e ) {
			var btns = Array.prototype.slice.call( menu.querySelectorAll( 'button' ) );
			var i = btns.indexOf( document.activeElement );
			if ( 'ArrowDown' === e.key ) {
				btns[ ( i + 1 ) % btns.length ].focus();
			} else if ( 'ArrowUp' === e.key ) {
				btns[ ( i - 1 + btns.length ) % btns.length ].focus();
			} else if ( 'Escape' === e.key || 'Tab' === e.key ) {
				self.closeMenu();
				var row = self.rows().filter( function ( r ) {
					return r.dataset.key === String( f.id );
				} )[ 0 ];
				if ( row ) {
					row.focus();
				}
			} else {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
		} );
		// On the page, not in the pane, so a short or scrolling pane never clips it.
		document.body.appendChild( menu );
		var a = anchor.getBoundingClientRect();
		var h = menu.offsetHeight;
		var w = menu.offsetWidth;
		var top = a.bottom + 4;
		if ( top + h > window.innerHeight - 8 ) {
			top = Math.max( 8, a.top - h - 4 );
		}
		menu.style.top = top + 'px';
		menu.style.left = Math.max( 8, Math.min( a.right - w, window.innerWidth - w - 8 ) ) + 'px';
		this.menuEl = menu;
		this.menuClose = function () {
			self.closeMenu();
		};
		window.addEventListener( 'resize', this.menuClose );
		this.root.addEventListener( 'scroll', this.menuClose, true );
		menu.querySelector( 'button' ).focus();
	};

	Tree.prototype.closeMenu = function () {
		if ( this.menuEl ) {
			this.menuEl.remove();
			this.menuEl = null;
			window.removeEventListener( 'resize', this.menuClose );
			this.root.removeEventListener( 'scroll', this.menuClose, true );
		}
	};

	Tree.prototype.confirmDelete = function ( f ) {
		var self = this;
		var text = this.isMedia
			? sprintf( __( 'Delete the folder "%s"? Its files stay in the library and move to Uncategorised. Its subfolders move up one level.', 'medialoft' ), f.name )
			: sprintf( __( 'Delete the folder "%s"? Its items are not deleted: they move to Uncategorised. Its subfolders move up one level.', 'medialoft' ), f.name );
		confirmDialog( sprintf( __( 'Delete “%s”?', 'medialoft' ), f.name ), text, __( 'Delete folder', 'medialoft' ), this.rows().filter( function ( r ) {
			return r.dataset.key === String( f.id );
		} )[ 0 ] ).then( function ( ok ) {
			if ( ok ) {
				self.removeFolder( f );
			}
		} );
	};

	Tree.prototype.removeFolder = function ( f ) {
		var self = this;
		var wasCurrent = this.current === f.id;
		this.store
			.remove( f.id )
			.then( function () {
				self.say( sprintf( __( 'Folder "%s" deleted.', 'medialoft' ), f.name ) );
				if ( wasCurrent ) {
					self.select( null );
				}
			} )
			.catch( function ( e ) {
				self.say( errorText( e ) );
			} );
	};

	/** Accept dropped items or folders. id: null = All files, -1 = Uncategorised, n = folder. */
	Tree.prototype.dropTarget = function ( li, id ) {
		var self = this;
		var accepts = function () {
			if ( ! dragPayload || dragPayload.context !== self.context || ! cfg.canManage ) {
				return false;
			}
			if ( 'items' === dragPayload.type ) {
				return null !== id;
			}
			if ( NONE === id ) {
				return false;
			}
			if ( null === id ) {
				return true;
			}
			return dragPayload.id !== id && ! self.store.isInside( id, dragPayload.id );
		};
		li.addEventListener( 'dragover', function ( e ) {
			if ( accepts() ) {
				e.preventDefault();
				e.dataTransfer.dropEffect = 'move';
				li.classList.add( 'is-drop' );
			}
		} );
		li.addEventListener( 'dragleave', function () {
			li.classList.remove( 'is-drop' );
		} );
		li.addEventListener( 'drop', function ( e ) {
			li.classList.remove( 'is-drop' );
			if ( ! accepts() ) {
				return;
			}
			e.preventDefault();
			var p = dragPayload;
			dragPayload = null;
			document.body.classList.remove( 'medialoft-dragging' );
			if ( 'items' === p.type ) {
				var target = NONE === id ? 0 : id;
				self.store
					.move( p.ids, target )
					.then( function ( r ) {
						var name = target ? ( self.store.get( target ) || {} ).name : __( 'Uncategorised', 'medialoft' );
						var text = self.isMedia
							? sprintf( _n( '%1$d file moved to %2$s.', '%1$d files moved to %2$s.', r.moved, 'medialoft' ), r.moved, name )
							: sprintf( _n( '%1$d item moved to %2$s.', '%1$d items moved to %2$s.', r.moved, 'medialoft' ), r.moved, name );
						var skipped = p.ids.length - r.moved;
						if ( skipped > 0 ) {
							text += ' ' + ( self.isMedia
								? sprintf( _n( '%d file was not moved: you can only move files you are allowed to edit.', '%d files were not moved: you can only move files you are allowed to edit.', skipped, 'medialoft' ), skipped )
								: sprintf( _n( '%d item was not moved: you can only move items you are allowed to edit.', '%d items were not moved: you can only move items you are allowed to edit.', skipped, 'medialoft' ), skipped ) );
						}
						self.say( text );
					} )
					.catch( function ( err ) {
						self.say( errorText( err ) );
					} );
			} else {
				var parent = null === id ? 0 : id;
				if ( parent ) {
					self.open[ parent ] = true;
					self.saveOpen();
				}
				self.store.update( p.id, { parent: parent } ).catch( function ( err ) {
					self.say( errorText( err ) );
				} );
			}
		} );
	};

	/* --------------------------------------------------- dragging items out */

	function dragGhost( n ) {
		var g = el( 'div', { className: 'cb medialoft-ghost', 'data-theme': 'light', text: sprintf( _n( 'Move %d file', 'Move %d files', n, 'medialoft' ), n ) } );
		document.body.appendChild( g );
		setTimeout( function () {
			g.remove();
		}, 0 );
		return g;
	}

	function startItemsDrag( e, ids, context ) {
		if ( ! ids.length || ! cfg.canManage ) {
			return;
		}
		dragPayload = { type: 'items', ids: ids, context: context };
		// Core's "Drop files to upload" window reacts to every drag; ours carry no files.
		document.body.classList.add( 'medialoft-dragging' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( DRAG_ITEMS, JSON.stringify( ids ) );
		e.dataTransfer.setData( 'text/plain', ids.join( ',' ) );
		if ( e.dataTransfer.setDragImage ) {
			e.dataTransfer.setDragImage( dragGhost( ids.length ), 12, 12 );
		}
	}

	document.addEventListener( 'dragend', function () {
		dragPayload = null;
		document.body.classList.remove( 'medialoft-dragging' );
		Array.prototype.forEach.call( document.querySelectorAll( '.medialoft-row.is-drop' ), function ( r ) {
			r.classList.remove( 'is-drop' );
		} );
	} );

	/* ------------------------------------------------------ host: wp.media */

	function mediaHost() {
		var media = window.wp && window.wp.media;
		if ( ! media || ! media.view || ! media.view.AttachmentsBrowser || media.view.AttachmentsBrowser.medialoft ) {
			return;
		}

		// Thumbnails can be dragged onto folders.
		var Attachment = media.view.Attachment;
		var origRender = Attachment.prototype.render;
		Attachment.prototype.render = function () {
			var r = origRender.apply( this, arguments );
			if ( cfg.canManage && this.el && this.model && this.model.id ) {
				this.el.setAttribute( 'draggable', 'true' );
			}
			return r;
		};

		var Browser = media.view.AttachmentsBrowser;
		var Extended = Browser.extend( {
			initialize: function () {
				Browser.prototype.initialize.apply( this, arguments );
				var props = this.collection && this.collection.props;
				if ( ! props || ! props.get( 'query' ) ) {
					return;
				}
				var self = this;
				var remembered = storageGet( 'last:attachment', null );
				var start = null === remembered || undefined === remembered ? null : remembered;
				if ( null !== start ) {
					props.set( { medialoft_folder: start } );
					setUploadFolder( start );
				}
				this.$el.addClass( 'medialoft-has-tree' );
				var pane = el( 'div', { className: 'cb medialoft-pane', 'data-theme': 'light' } );
				this.medialoftPane = pane;
				this.el.insertBefore( pane, this.el.firstChild );
				// Backbone subviews re-render by replacing this element's children: put the pane back each time.
				if ( window.MutationObserver ) {
					this.medialoftObserver = new window.MutationObserver( function () {
						if ( pane.parentNode !== self.el ) {
							self.el.insertBefore( pane, self.el.firstChild );
						}
					} );
					this.medialoftObserver.observe( this.el, { childList: true } );
				}
				this.medialoftTree = new Tree( pane, {
					context: 'attachment',
					current: start,
					host: { type: 'media', browser: this },
					onSelect: function ( id ) {
						storageSet( 'last:attachment', id );
						setUploadFolder( id );
						if ( null === id ) {
							props.unset( 'medialoft_folder' );
						} else {
							props.set( { medialoft_folder: id } );
						}
					},
				} );

				this.$el.on( 'dragstart', '.attachment', function ( e ) {
					var id = parseInt( this.getAttribute( 'data-id' ), 10 );
					var sel = self.options.selection;
					var ids = [ id ];
					if ( sel && sel.get( id ) && sel.length > 1 ) {
						ids = sel.pluck( 'id' );
					}
					startItemsDrag( e.originalEvent, ids, 'attachment' );
				} );

				var refresh = function ( context ) {
					if ( 'attachment' === context && self.collection && self.collection.props.get( 'medialoft_folder' ) !== undefined ) {
						self.collection.props.set( { ignore: +new Date() } );
					}
				};
				movedListeners.push( refresh );
				this.on( 'remove', function () {
					if ( self.medialoftObserver ) {
						self.medialoftObserver.disconnect();
					}
					var i = movedListeners.indexOf( refresh );
					if ( i > -1 ) {
						movedListeners.splice( i, 1 );
					}
				} );
			},
		} );
		Extended.medialoft = true;
		media.view.AttachmentsBrowser = Extended;

		// Counts change when uploads finish.
		if ( window.wp.Uploader && window.wp.Uploader.queue ) {
			window.wp.Uploader.queue.on( 'reset', function () {
				store( 'attachment' ).load();
			} );
		}

		// Counts change when the Folder field in the details panel is saved.
		if ( window.jQuery ) {
			window.jQuery( document ).ajaxComplete( function ( event, xhr, settings ) {
				if ( settings && 'string' === typeof settings.data && -1 !== settings.data.indexOf( 'action=save-attachment-compat' ) && -1 !== settings.data.indexOf( 'medialoft_folder_id' ) ) {
					store( 'attachment' ).load();
				}
			} );
		}
	}

	/* Uploads go into the open folder. */
	function setUploadFolder( id ) {
		uploadFolder = id > 0 ? id : null;
	}

	function patchUploader() {
		var Uploader = window.wp && window.wp.Uploader;
		if ( ! cfg.uploadTo || ! Uploader || Uploader.medialoft ) {
			return;
		}
		Uploader.medialoft = true;
		var origInit = Uploader.prototype.init;
		Uploader.prototype.init = function () {
			if ( origInit ) {
				origInit.apply( this, arguments );
			}
			if ( this.uploader && this.uploader.bind ) {
				this.uploader.bind( 'BeforeUpload', beforeUpload );
			}
		};
	}

	function beforeUpload( up ) {
		up.settings.multipart_params = up.settings.multipart_params || {};
		if ( uploadFolder ) {
			up.settings.multipart_params.medialoft_folder = uploadFolder;
		} else {
			delete up.settings.multipart_params.medialoft_folder;
		}
	}

	/* --------------------------------------------------- host: list screen */

	function listHost() {
		var wrap = document.querySelector( '#wpbody-content > .wrap' );
		if ( ! wrap ) {
			return;
		}
		var layout = el( 'div', { className: 'medialoft-layout' } );
		var pane = el( 'div', { className: 'cb medialoft-pane medialoft-pane--list', 'data-theme': 'light' } );
		wrap.parentNode.insertBefore( layout, wrap );
		layout.appendChild( pane );
		layout.appendChild( wrap );
		var context = cfg.context;

		new Tree( pane, {
			context: context,
			current: null === cfg.current || undefined === cfg.current ? null : cfg.current,
			host: { type: 'list' },
			onSelect: function ( id ) {
				var url = new URL( cfg.listUrl, window.location.href );
				url.searchParams.delete( 'medialoft_folder' );
				url.searchParams.delete( 'paged' );
				if ( null !== id ) {
					url.searchParams.set( 'medialoft_folder', String( id ) );
				}
				window.location.assign( url.toString() );
			},
		} );

		var body = document.getElementById( 'the-list' );
		if ( body && cfg.canManage ) {
			Array.prototype.forEach.call( body.querySelectorAll( 'tr[id^="post-"]' ), function ( tr ) {
				tr.setAttribute( 'draggable', 'true' );
			} );
			body.addEventListener( 'dragstart', function ( e ) {
				var tr = e.target.closest && e.target.closest( 'tr[id^="post-"]' );
				if ( ! tr ) {
					return;
				}
				var id = parseInt( tr.id.replace( 'post-', '' ), 10 );
				var ids = [ id ];
				var box = tr.querySelector( 'th.check-column input[type="checkbox"]' );
				if ( box && box.checked ) {
					ids = Array.prototype.map.call( body.querySelectorAll( 'th.check-column input[type="checkbox"]:checked' ), function ( b ) {
						return parseInt( b.value, 10 );
					} );
				}
				startItemsDrag( e, ids, context );
			} );
		}
		movedListeners.push( function ( ctx ) {
			if ( ctx === context ) {
				window.setTimeout( function () {
					window.location.reload();
				}, 700 );
			}
		} );
	}

	/* --------------------------------------------------- host: Add New page */

	function uploadHost() {
		var select = document.getElementById( 'medialoft-upload-folder' );
		if ( ! select ) {
			return;
		}
		var last = storageGet( 'last:attachment', null );
		if ( last > 0 && select.querySelector( 'option[value="' + last + '"]' ) ) {
			select.value = String( last );
		}
		var apply = function () {
			var up = window.uploader;
			if ( up && up.settings ) {
				up.settings.multipart_params = up.settings.multipart_params || {};
				var v = parseInt( select.value, 10 );
				if ( v > 0 ) {
					up.settings.multipart_params.medialoft_folder = v;
				} else {
					delete up.settings.multipart_params.medialoft_folder;
				}
			}
		};
		select.addEventListener( 'change', function () {
			storageSet( 'last:attachment', parseInt( select.value, 10 ) > 0 ? parseInt( select.value, 10 ) : null );
			apply();
		} );
		window.addEventListener( 'load', function () {
			apply();
			if ( window.uploader && window.uploader.bind ) {
				window.uploader.bind( 'BeforeUpload', apply );
			}
		} );
	}

	/* ----------------------------------------------------------------- boot */

	window.medialoft = {
		NONE: NONE,
		ext: ext,
		Tree: Tree,
		store: store,
		config: cfg,
		el: el,
		icon: icon,
		onMoved: function ( fn ) {
			movedListeners.push( fn );
		},
		onChanged: function ( fn ) {
			changedListeners.push( fn );
		},
	};

	function boot() {
		if ( 'list' === cfg.mode ) {
			listHost();
		} else if ( 'upload' === cfg.mode ) {
			uploadHost();
		}
	}

	// The media host must patch wp.media before any frame is created, so it runs now, not on DOM ready.
	if ( window.wp && window.wp.media ) {
		mediaHost();
		patchUploader();
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
