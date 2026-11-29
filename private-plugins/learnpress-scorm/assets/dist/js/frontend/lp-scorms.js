/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./assets/src/js/lp-read-source-scorm.js"
/*!***********************************************!*\
  !*** ./assets/src/js/lp-read-source-scorm.js ***!
  \***********************************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   initScormPlayer: () => (/* binding */ initScormPlayer)
/* harmony export */ });
/**
 * Shared logic to read a SCORM package's manifest items and drive the
 * iframe-based player. Provides a minimal SCORM 2004 RTE (API_1484_11)
 * so packages can Initialize/GetValue/SetValue/Commit/Terminate and issue
 * "jump" navigation requests (e.g. "Skip to the Test").
 *
 * Used by both assets/src/js/admin/lp-admin-scorm.js (preview) and
 * assets/src/js/frontend/lp-scorms.js (player).
 */

const SCORM_TRUE = 'true';

/**
 * Get (creating if needed) the per-item cmi data store for the item
 * currently loaded in the player.
 *
 * @param {Object} player Player state.
 * @return {Object} Data store for the current item.
 */
function getCurrentItemStore( player ) {
	const item = player.items[ player.currentIndex ];
	if ( ! player.data[ item.id ] ) {
		player.data[ item.id ] = {};
	}
	return player.data[ item.id ];
}

const COMPLETED_STATUSES = [ 'completed', 'passed' ];

/**
 * Check whether a given cmi element is a completion/success status (SCORM 2004).
 *
 * @param {string} element SCORM 2004 data model element.
 * @return {bool}
 */
function isCompletionElement( element ) {
	if ( element === 'cmi.completion_status' || element === 'cmi.success_status' ) {
		return true;
	}
	return /^cmi\.objectives\.\d+\.success_status$/.test( element );
}

/**
 * Check whether a given cmi element is a completion status (SCORM 1.2).
 *
 * @param {string} element SCORM 1.2 data model element.
 * @return {bool}
 */
function isCompletionElement12( element ) {
	return element === 'cmi.core.lesson_status';
}

/**
 * Check whether the item at the given index has been marked completed.
 *
 * @param {Object} player Player state.
 * @param {number} index  Item index.
 * @return {bool}
 */
function isItemCompleted( player, index ) {
	const item = player.items[ index ];
	return !! item && player.completedItemIds.has( item.id );
}

/**
 * Check whether the item at the given index is currently accessible.
 *
 * The first item is always accessible. Other items that declare
 * `requires_previous` are accessible only once the previous item is completed.
 *
 * @param {Object} player Player state.
 * @param {number} index  Item index.
 * @return {bool}
 */
function isItemAccessible( player, index ) {
	const item = player.items[ index ];
	if ( ! item ) {
		return false;
	}
	if ( index === 0 || ! item.requires_previous ) {
		return true;
	}
	return isItemCompleted( player, index - 1 );
}

/**
 * Update sidebar classes to reflect whether each item is currently accessible.
 *
 * @param {Object} player Player state.
 */
function updateSidebarState( player ) {
	if ( ! player.sidebarItems ) {
		return;
	}
	player.sidebarItems.forEach( ( sidebarItem, index ) => {
		const accessible = isItemAccessible( player, index );
		sidebarItem.classList.toggle( 'disabled', ! accessible );
		sidebarItem.setAttribute( 'aria-disabled', String( ! accessible ) );
	} );
}

/**
 * Highlight the sidebar item matching player.currentIndex and clear the rest.
 *
 * @param {Object} player Player state.
 */
function updateActiveSidebarItem( player ) {
	if ( ! player.sidebarItems ) {
		return;
	}
	const currentItem = player.items[ player.currentIndex ];
	player.sidebarItems.forEach( ( sidebarItem ) => {
		const itemId = sidebarItem.getAttribute( 'data-item-id' );
		const isActive = !! currentItem && itemId === currentItem.id;
		sidebarItem.classList.toggle( 'active', isActive );
	} );
}

/**
 * Load the item at player.currentIndex into the iframe.
 *
 * @param {Object} player Player state.
 */
function loadCurrentItem( player ) {
	const item = player.items[ player.currentIndex ];
	if ( ! item ) {
		return;
	}
	player.iframe.src = player.packageUrl + item.href + ( item.parameters || '' );
	updateActiveSidebarItem( player );
	updateSidebarState( player );
}

/**
 * Build the sidebar menu (item list + toggle button) and insert it into the
 * player container, before the iframe.
 *
 * @param {Object}      player    Player state.
 * @param {HTMLElement} container Player container element.
 */
function buildSidebar( player, container ) {
	const toggle = document.createElement( 'button' );
	toggle.type = 'button';
	toggle.className = 'lp-scorm-sidebar-toggle';
	toggle.setAttribute( 'aria-label', 'Toggle menu' );
	toggle.innerHTML = '<span></span><span></span><span></span>';
	toggle.addEventListener( 'click', () => {
		container.classList.toggle( 'lp-scorm-sidebar-collapsed' );
	} );

	const sidebar = document.createElement( 'div' );
	sidebar.className = 'lp-scorm-sidebar';

	const header = document.createElement( 'div' );
	header.className = 'lp-scorm-sidebar-header';
	header.textContent = 'Contents';

	const list = document.createElement( 'ul' );
	list.className = 'lp-scorm-sidebar-list';

	const sidebarItems = player.items.map( ( item, index ) => {
		const listItem = document.createElement( 'li' );
		listItem.className = 'lp-scorm-sidebar-item';
		listItem.textContent = item.title || item.id;
		listItem.setAttribute( 'data-item-id', item.id );
		listItem.addEventListener( 'click', () => {
			goToItemById( player, item.id );
		} );

		if ( ! isItemAccessible( player, index ) ) {
			const previousItem = player.items[ index - 1 ];
			const previousTitle  = previousItem && previousItem.title ? previousItem.title : 'the previous item';
			listItem.setAttribute( 'title', `Complete "${ previousTitle }" first to access this item.` );
		}

		list.appendChild( listItem );
		return listItem;
	} );

	sidebar.appendChild( header );
	sidebar.appendChild( list );
	container.insertBefore( sidebar, container.firstChild );
	container.insertBefore( toggle, sidebar );

	player.sidebarItems = sidebarItems;
}

/**
 * Switch the player to the item matching the given manifest identifier.
 *
 * @param {Object} player Player state.
 * @param {string} itemId Manifest item identifier to jump to.
 */
function goToItemById( player, itemId ) {
	const index = player.items.findIndex( ( item ) => item.id === itemId );
	if ( -1 === index || ! isItemAccessible( player, index ) ) {
		return;
	}
	player.currentIndex = index;
	loadCurrentItem( player );
}

/**
 * Build an in-memory SCORM 1.2 API implementation bound to a player.
 *
 * @param {Object} player Player state.
 * @return {Object} SCORM 1.2 API implementation.
 */
function createScormApi12( player ) {
	return {
		LMSInitialize() {
			return SCORM_TRUE;
		},
		LMSFinish() {
			return SCORM_TRUE;
		},
		LMSGetValue( element ) {
			const store = getCurrentItemStore( player );
			return Object.prototype.hasOwnProperty.call( store, element ) ? store[ element ] : '';
		},
		LMSSetValue( element, value ) {
			getCurrentItemStore( player )[ element ] = String( value );
			if ( isCompletionElement12( element ) ) {
				const normalized = String( value ).toLowerCase();
				if ( COMPLETED_STATUSES.includes( normalized ) ) {
					const currentItem = player.items[ player.currentIndex ];
					if ( currentItem ) {
						player.completedItemIds.add( currentItem.id );
						updateSidebarState( player );
					}
				}
			}
			return SCORM_TRUE;
		},
		LMSCommit() {
			return SCORM_TRUE;
		},
		LMSGetLastError() {
			return '0';
		},
		LMSGetErrorString() {
			return '';
		},
		LMSGetDiagnostic() {
			return '';
		},
	};
}

/**
 * Build an in-memory SCORM 2004 API_1484_11 implementation bound to a player.
 *
 * @param {Object} player Player state.
 * @return {Object} API_1484_11 implementation.
 */
function createScormApi( player ) {
	return {
		Initialize() {
			return SCORM_TRUE;
		},
		Terminate() {
			const store   = getCurrentItemStore( player );
			const request = store[ 'adl.nav.request' ] || '';
			store[ 'adl.nav.request' ] = '';

			const match = /^\{target=([^}]+)\}jump$/.exec( request );
			if ( match ) {
				goToItemById( player, match[ 1 ] );
			}

			return SCORM_TRUE;
		},
		GetValue( element ) {
			if ( 'adl.data._count' === element ) {
				return '0';
			}
			const store = getCurrentItemStore( player );
			return Object.prototype.hasOwnProperty.call( store, element ) ? store[ element ] : '';
		},
		SetValue( element, value ) {
			getCurrentItemStore( player )[ element ] = String( value );
			if ( isCompletionElement( element ) ) {
				const normalized = String( value ).toLowerCase();
				if ( COMPLETED_STATUSES.includes( normalized ) ) {
					const currentItem = player.items[ player.currentIndex ];
					if ( currentItem ) {
						player.completedItemIds.add( currentItem.id );
						updateSidebarState( player );
					}
				}
			}
			return SCORM_TRUE;
		},
		Commit() {
			return SCORM_TRUE;
		},
		GetLastError() {
			return '0';
		},
		GetErrorString() {
			return '';
		},
		GetDiagnostic() {
			return '';
		},
	};
}

/**
 * Initialize a SCORM player inside a container element.
 *
 * Expects the container to have:
 * - a `data-package-url` attribute (base URL of the extracted package)
 * - a `data-items` attribute (JSON array of {id, title, href})
 * - a `data-scorm-version` attribute ('1.2' or '2004')
 * - a child <iframe> that will be used to display the current SCO
 *
 * @param {HTMLElement} container Player container element.
 */
function initScormPlayer( container ) {
	if ( ! container ) {
		return;
	}

	const iframe = container.querySelector( 'iframe' );
	if ( ! iframe ) {
		return;
	}

	let items = [];
	try {
		items = JSON.parse( container.getAttribute( 'data-items' ) || '[]' );
	} catch ( e ) {
		items = [];
	}

	if ( ! items.length ) {
		return;
	}

	const player = {
		packageUrl: container.getAttribute( 'data-package-url' ) || '',
		items,
		currentIndex: 0,
		data: {},
		completedItemIds: new Set(),
		iframe,
	};

	if ( items.length > 1 ) {
		buildSidebar( player, container );
		updateSidebarState( player );
	}

	const scormVersion = ( container.getAttribute( 'data-scorm-version' ) || '' ).trim();

	if ( '1.2' === scormVersion ) {
		window.API = createScormApi12( player );
	} else {
		window.API_1484_11 = createScormApi( player );
	}

	loadCurrentItem( player );
}


/***/ },

/***/ "./assets/src/js/utils.js"
/*!********************************!*\
  !*** ./assets/src/js/utils.js ***!
  \********************************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   debounce: () => (/* binding */ debounce),
/* harmony export */   eventHandlers: () => (/* binding */ eventHandlers),
/* harmony export */   getDataOfForm: () => (/* binding */ getDataOfForm),
/* harmony export */   getFieldKeysOfForm: () => (/* binding */ getFieldKeysOfForm),
/* harmony export */   listenElementCreated: () => (/* binding */ listenElementCreated),
/* harmony export */   listenElementViewed: () => (/* binding */ listenElementViewed),
/* harmony export */   lpAddQueryArgs: () => (/* binding */ lpAddQueryArgs),
/* harmony export */   lpAjaxParseJsonOld: () => (/* binding */ lpAjaxParseJsonOld),
/* harmony export */   lpClassName: () => (/* binding */ lpClassName),
/* harmony export */   lpFetchAPI: () => (/* binding */ lpFetchAPI),
/* harmony export */   lpGetCurrentURLNoParam: () => (/* binding */ lpGetCurrentURLNoParam),
/* harmony export */   lpInitFullscreenViewButtons: () => (/* binding */ lpInitFullscreenViewButtons),
/* harmony export */   lpOnElementReady: () => (/* binding */ lpOnElementReady),
/* harmony export */   lpSetLoadingEl: () => (/* binding */ lpSetLoadingEl),
/* harmony export */   lpShowHideEl: () => (/* binding */ lpShowHideEl),
/* harmony export */   lpToggleEnable: () => (/* binding */ lpToggleEnable),
/* harmony export */   mergeDataWithDatForm: () => (/* binding */ mergeDataWithDatForm),
/* harmony export */   toggleCollapse: () => (/* binding */ toggleCollapse)
/* harmony export */ });
/**
 * Utils functions
 *
 * @param url
 * @param data
 * @param functions
 * @since 4.2.5.1
 * @version 1.0.6
 */
const lpClassName = {
	hidden: 'lp-hidden',
	loading: 'loading',
	elCollapse: 'lp-collapse',
	elSectionToggle: '.lp-section-toggle',
	elTriggerToggle: '.lp-trigger-toggle',
	elBtnFullScreen: '.lp-btn-full-screen-view',
	elFullScreen: 'lp-full-screen-view',
	elBtnFullScreenClose: 'lp-full-screen-view__close',
};

const lpFetchAPI = ( url, data = {}, functions = {} ) => {
	if ( 'function' === typeof functions.before ) {
		functions.before();
	}

	fetch( url, { method: 'GET', ...data } )
		.then( ( response ) => response.json() )
		.then( ( response ) => {
			if ( 'function' === typeof functions.success ) {
				functions.success( response );
			}
		} )
		.catch( ( err ) => {
			if ( 'function' === typeof functions.error ) {
				functions.error( err );
			}
		} )
		.finally( () => {
			if ( 'function' === typeof functions.completed ) {
				functions.completed();
			}
		} );
};

/**
 * Get current URL without params.
 *
 * @since 4.2.5.1
 */
const lpGetCurrentURLNoParam = () => {
	let currentUrl = window.location.href;
	const hasParams = currentUrl.includes( '?' );
	if ( hasParams ) {
		currentUrl = currentUrl.split( '?' )[ 0 ];
	}

	return currentUrl;
};

const lpAddQueryArgs = ( endpoint, args ) => {
	const url = new URL( endpoint );

	Object.keys( args ).forEach( ( arg ) => {
		url.searchParams.set( arg, args[ arg ] );
	} );

	return url;
};

/**
 * Listen element viewed.
 *
 * @param el
 * @param callback
 * @since 4.2.5.8
 */
const listenElementViewed = ( el, callback ) => {
	const observerSeeItem = new IntersectionObserver( function ( entries ) {
		for ( const entry of entries ) {
			if ( entry.isIntersecting ) {
				callback( entry );
			}
		}
	} );

	observerSeeItem.observe( el );
};

/**
 * Listen element created.
 *
 * @param callback
 * @since 4.2.5.8
 */
const listenElementCreated = ( callback ) => {
	const observerCreateItem = new MutationObserver( function ( mutations ) {
		mutations.forEach( function ( mutation ) {
			if ( mutation.addedNodes ) {
				mutation.addedNodes.forEach( function ( node ) {
					if ( node.nodeType === 1 ) {
						callback( node );
					}
				} );
			}
		} );
	} );

	observerCreateItem.observe( document, { childList: true, subtree: true } );
	// End.
};

/**
 * Listen element created.
 *
 * @param selector
 * @param callback
 * @since 4.2.7.1
 */
const lpOnElementReady = ( selector, callback ) => {
	const element = document.querySelector( selector );
	if ( element ) {
		callback( element );
		return;
	}

	const observer = new MutationObserver( ( mutations, obs ) => {
		const element = document.querySelector( selector );
		if ( element ) {
			obs.disconnect();
			callback( element );
		}
	} );

	observer.observe( document.documentElement, {
		childList: true,
		subtree: true,
	} );
};

// Parse JSON from string with content include LP_AJAX_START.
const lpAjaxParseJsonOld = ( data ) => {
	if ( typeof data !== 'string' ) {
		return data;
	}

	const m = String.raw( { raw: data } ).match(
		/<-- LP_AJAX_START -->(.*)<-- LP_AJAX_END -->/s
	);

	try {
		if ( m ) {
			data = JSON.parse( m[ 1 ].replace( /(?:\r\n|\r|\n)/g, '' ) );
		} else {
			data = JSON.parse( data );
		}
	} catch ( e ) {
		data = {};
	}

	return data;
};

// status 0: hide, 1: show
const lpShowHideEl = ( el, status = 0 ) => {
	if ( ! el ) {
		return;
	}

	if ( ! status ) {
		el.classList.add( lpClassName.hidden );
	} else {
		el.classList.remove( lpClassName.hidden );
	}
};

// status 0: hide, 1: show
const lpSetLoadingEl = ( el, status ) => {
	if ( ! el ) {
		return;
	}

	if ( ! status ) {
		el.classList.remove( lpClassName.loading );
	} else {
		el.classList.add( lpClassName.loading );
	}
};

// Toggle collapse section
const toggleCollapse = (
	e,
	target,
	elTriggerClassName = '',
	elsExclude = [],
	callback
) => {
	if ( ! elTriggerClassName ) {
		elTriggerClassName = lpClassName.elTriggerToggle;
	}

	// Exclude elements, which should not trigger the collapse toggle
	if ( elsExclude && elsExclude.length > 0 ) {
		for ( const elExclude of elsExclude ) {
			if ( target.closest( elExclude ) ) {
				return;
			}
		}
	}

	const elTrigger = target.closest( elTriggerClassName );
	if ( ! elTrigger ) {
		return;
	}

	//console.log( 'elTrigger', elTrigger );

	const elSectionToggle = elTrigger.closest(
		`${ lpClassName.elSectionToggle }`
	);
	if ( ! elSectionToggle ) {
		return;
	}

	elSectionToggle.classList.toggle( `${ lpClassName.elCollapse }` );

	if ( 'function' === typeof callback ) {
		callback( elSectionToggle );
	}
};

// Get data of form
const getDataOfForm = ( form ) => {
	const dataSend = {};
	const formData = new FormData( form );
	for ( const pair of formData.entries() ) {
		const key = pair[ 0 ];
		const value = formData.getAll( key );
		if ( ! dataSend.hasOwnProperty( key ) ) {
			// Convert value array to string.
			dataSend[ key ] = value.join( ',' );
		}
	}

	return dataSend;
};

// Get field keys of form
const getFieldKeysOfForm = ( form ) => {
	const keys = [];
	const elements = form.elements;
	for ( let i = 0; i < elements.length; i++ ) {
		const name = elements[ i ].name;
		if ( name && ! keys.includes( name ) ) {
			keys.push( name );
		}
	}
	return keys;
};

// Merge data handle with data form.
const mergeDataWithDatForm = ( elForm, dataHandle ) => {
	const dataForm = getDataOfForm( elForm );
	const keys = getFieldKeysOfForm( elForm );
	keys.forEach( ( key ) => {
		if ( ! dataForm.hasOwnProperty( key ) ) {
			delete dataHandle[ key ];
		} else if ( dataForm[ key ][ 0 ] === '' ) {
			delete dataForm[ key ];
			delete dataHandle[ key ];
		}
	} );

	dataHandle = { ...dataHandle, ...dataForm };

	return dataHandle;
};

/**
 * Event trigger
 * For each list of event handlers, listen event on document.
 *
 * eventName: 'click', 'change', ...
 * eventHandlers = [ { selector: '.lp-button', callBack: function(){}, class: object } ]
 *
 * @param eventName
 * @param eventHandlers
 */
const eventHandlers = ( eventName, eventHandlers ) => {
	document.addEventListener( eventName, ( e ) => {
		const target = e.target;
		let args = {
			e,
			target,
		};

		eventHandlers.forEach( ( eventHandler ) => {
			args = { ...args, ...eventHandler };

			//console.log( args );

			// Check condition before call back
			if ( eventHandler.conditionBeforeCallBack ) {
				if ( eventHandler.conditionBeforeCallBack( args ) !== true ) {
					return;
				}
			}

			// Special check for keydown event with checkIsEventEnter = true
			if ( eventName === 'keydown' && eventHandler.checkIsEventEnter ) {
				if ( e.key !== 'Enter' ) {
					return;
				}
			}

			if ( target.closest( eventHandler.selector ) ) {
				if ( eventHandler.class ) {
					// Call method of class, function callBack will understand exactly {this} is class object.
					eventHandler.class[ eventHandler.callBack ]( args );
				} else {
					// For send args is objected, {this} is eventHandler object, not class object.
					eventHandler.callBack( args );
				}
			}
		} );
	} );
};

/**
 * Debounce - delays function execution until after `wait` ms of inactivity.
 *
 * Each call resets the timer. Only the last call in a burst executes.
 *
 * USE CASES:
 * - Search inputs, form validation, window resize
 * - Multiple elements need independent timers
 * - When you need to call with different arguments
 *
 * EXAMPLES:
 * const debouncedSearch = debounce( (query) => fetchResults(query), 300 );
 * searchInput.addEventListener('input', (e) => debouncedSearch(e.target.value));
 *
 * const debouncedResize = debounce( recalculateLayout, 250 );
 * window.addEventListener('resize', debouncedResize);
 *
 * ⚠️ Create ONCE outside event handlers, not inside.
 *
 * @param {Function} func - Function to debounce (can be anonymous)
 * @param {number}   wait - Milliseconds to wait (default: 500)
 * @return {Function} Debounced wrapper function
 * @since 4.3.7
 * @version 1.0.0
 */
const debounce = ( func, wait = 500 ) => {
	let timer;

	return ( args ) => {
		clearTimeout( timer );
		timer = setTimeout( () => func( args ), wait );
	};
};

/**
 * Initialize lp-toggle-enable components.
 *
 * Finds all `.lp-toggle-enable` elements and wires up toggle behavior.
 * Reads initial state from `data-enabled` attribute ("true"/"false").
 * Calls `data-on-toggle` callback (if provided via options) on state change.
 *
 * HTML structure:
 * <label class="lp-toggle-enable" data-enabled="true">
 *   <input type="checkbox" class="lp-toggle-enable__input" />
 *   <span class="lp-toggle-enable__track"></span>
 * </label>
 *
 * @param {string}   selector CSS selector for toggle elements (default: '.lp-toggle-enable')
 * @param {Function} onToggle Optional callback( el, isEnabled ) called on state change
 * @since 4.3.7
 * @version 1.0.0
 */
const lpToggleEnable = (
	selector = '.lp-toggle-enable',
	onToggle = null
) => {
	const updateUI = ( toggle, isEnabled ) => {
		toggle.classList.toggle( 'is-enabled', isEnabled );
		const input = toggle.querySelector( '.lp-toggle-enable__input' );
		if ( input ) {
			input.checked = isEnabled;
			input.value = isEnabled ? '1' : '0';
		}
	};

	// Delegate click handling via eventHandlers.
	eventHandlers( 'click', [
		{
			selector,
			callBack: ( args ) => {
				const { e, target } = args;
				const toggle = target.closest( selector );

				if ( ! toggle || toggle.classList.contains( 'is-disabled' ) ) {
					return;
				}

				e.preventDefault();

				const isEnabled = ! toggle.classList.contains( 'is-enabled' );
				updateUI( toggle, isEnabled );

				if ( 'function' === typeof onToggle ) {
					onToggle( toggle, isEnabled );
				}
			},
		},
	] );
};

/**
 * Initialize custom fullscreen view buttons.
 *
 * Delegates clicks on `.lp-btn-full-screen-view` buttons to
 * `lpToggleFullscreenView`. Reads the `data-target` attribute to find the
 * target element. Falls back to the button's parent element when
 * `data-target` is not provided.
 *
 * @since 4.4.5
 * @version 1.0.0
 */
const lpInitFullscreenViewButtons = () => {
	if ( lpInitFullscreenViewButtons._initialized ) {
		return;
	}
	lpInitFullscreenViewButtons._initialized = true;

	const lpToggleFullscreenView = ( elTarget, elBtnFullScreen = null ) => {
		elTarget.classList.toggle( lpClassName.elFullScreen );

		if ( elTarget.classList.contains( lpClassName.elFullScreen ) ) {
			if (
				! elTarget.querySelector(
					`.${ lpClassName.elBtnFullScreenClose }`
				)
			) {
				const closeButton = document.createElement( 'button' );
				closeButton.type = 'button';
				closeButton.className = lpClassName.elBtnFullScreenClose;
				closeButton.setAttribute( 'aria-label', 'Close' );
				closeButton.innerHTML = lpData.i18n.closeButtonFullScreen || 'Close &times;';

				closeButton.addEventListener( 'click', ( e ) => {
					e.preventDefault();
					elTarget.classList.remove( lpClassName.elFullScreen );
					closeButton.remove();
				} );

				elTarget.appendChild( closeButton );
			}
		} else {
			const closeButton = elTarget.querySelector(
				`.${ lpClassName.elBtnFullScreenClose }`
			);
			if ( closeButton ) {
				closeButton.remove();
			}
		}
	};

	eventHandlers( 'click', [
		{
			selector: lpClassName.elBtnFullScreen,
			callBack: ( args ) => {
				const { e, target } = args;
				const elBtnFullScreen = target.closest(
					lpClassName.elBtnFullScreen
				);

				if ( ! elBtnFullScreen ) {
					console.log( 'No full screen button found' );
					return;
				}

				e.preventDefault();

				let elTarget = null;
				const targetSelector = elBtnFullScreen.dataset.targetFullscreen;
				if ( targetSelector ) {
					elTarget = document.querySelector( targetSelector );
				}

				if ( ! elTarget ) {
					console.log( 'No target element found' );
					return;
				}

				lpToggleFullscreenView( elTarget, elBtnFullScreen );
			},
		},
	] );
};


/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	const __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		const cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		const module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			const e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/define property getters */
/******/ 	(() => {
/******/ 		// define getter/value functions for harmony exports
/******/ 		__webpack_require__.d = (exports, definition) => {
/******/ 			if(Array.isArray(definition)) {
/******/ 				var i = 0;
/******/ 				while(i < definition.length) {
/******/ 					var key = definition[i++];
/******/ 					var binding = definition[i++];
/******/ 					if(!__webpack_require__.o(exports, key)) {
/******/ 						if(binding === 0) {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, value: definition[i++] });
/******/ 						} else {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, get: binding });
/******/ 						}
/******/ 					} else if(binding === 0) { i++; }
/******/ 				}
/******/ 			} else {
/******/ 				for(var key in definition) {
/******/ 					if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 						Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 					}
/******/ 				}
/******/ 			}
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	(() => {
/******/ 		__webpack_require__.o = (obj, prop) => (Object.hasOwn(obj, prop))
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	(() => {
/******/ 		// define __esModule on exports
/******/ 		__webpack_require__.r = (exports) => {
/******/ 			if(Symbol.toStringTag) {
/******/ 				Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 			}
/******/ 			Object.defineProperty(exports, '__esModule', { value: true });
/******/ 		};
/******/ 	})();
/******/ 	
/************************************************************************/
let __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
(() => {
/*!*********************************************!*\
  !*** ./assets/src/js/frontend/lp-scorms.js ***!
  \*********************************************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var lpScormAssetsJsPath_lp_read_source_scorm__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! lpScormAssetsJsPath/lp-read-source-scorm */ "./assets/src/js/lp-read-source-scorm.js");
/* harmony import */ var lpScormAssetsJsPath_utils__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! lpScormAssetsJsPath/utils */ "./assets/src/js/utils.js");
/**
 * Frontend SCORM scripts.
 */


 // eslint-disable-line import/no-unresolved

document.addEventListener( 'DOMContentLoaded', () => {
	document.querySelectorAll( '.lp-scorm-player' ).forEach( lpScormAssetsJsPath_lp_read_source_scorm__WEBPACK_IMPORTED_MODULE_0__.initScormPlayer );

	lpScormAssetsJsPath_utils__WEBPACK_IMPORTED_MODULE_1__.lpInitFullscreenViewButtons();
} );

})();

/******/ })()
;
//# sourceMappingURL=lp-scorms.js.map