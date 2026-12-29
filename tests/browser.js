// Checks the settings page scripts and the tag in a real browser.
// Needs Playwright. Run through tests/run.sh with BROWSER=1.
const assert = require( 'assert' );
const { chromium } = require( 'playwright' );

( async () => {
	const url = process.argv[ 2 ];
	const browser = await chromium.launch( { args: [ '--no-proxy-server' ] } );
	const errors = [];

	const page = await browser.newPage();
	page.on( 'pageerror', ( e ) => errors.push( e.message ) );
	await page.goto( url + '/wp-login.php' );
	// WordPress focuses the username field 200 ms after the page loads. Typing before
	// then can put the password in that field, so the form is never sent.
	await page.waitForSelector( '#user_login:focus' );
	await page.fill( '#user_login', 'admin' );
	await page.fill( '#user_pass', 'pw' );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
	await page.goto( url + '/wp-admin/options-general.php?page=pc_google_analytics_settings' );

	// Finds each field by the name and description a screen reader would read.
	const id = page.getByRole( 'textbox', { name: 'Google Analytics ID', exact: true } );
	assert.strictEqual( await id.getAttribute( 'id' ), 'google_analytics_id' );
	assert.match( await id.evaluate( ( input ) => document.getElementById( input.getAttribute( 'aria-describedby' ) ).textContent ), /measurement ID/ );
	assert.ok( ( await id.boundingBox() ).width > 300, 'ID field is wide enough' );
	const roles = page.getByRole( 'group', { name: 'Exclude Users From Tracking by role', exact: true } );
	assert.strictEqual( await roles.getByRole( 'checkbox' ).count(), 5 );
	assert.strictEqual( await page.getByRole( 'heading', { level: 1 } ).count(), 1 );
	assert.strictEqual( await page.locator( 'nav.nav-tab-wrapper .nav-tab' ).count(), 3 );
	for ( const name of [ 'Disable Tracking', 'color', 'select_multi' ] ) {
		assert.strictEqual( await page.getByLabel( name, { exact: true } ).count(), 1, name );
	}
	console.log( '  ok   headings, labels and descriptions' );

	// By keyboard alone: open the picker, type a colour, move the handle, close it.
	await page.focus( '.wp-color-result' );
	await page.keyboard.press( 'Enter' );
	await page.waitForSelector( '.iris-picker', { state: 'visible' } );
	await page.keyboard.press( 'Tab' );
	await page.keyboard.type( '#336699' );
	assert.strictEqual( await page.inputValue( '#test_color' ), '#336699' );
	// Iris reads typed text after a short delay, then colours the button.
	await page.waitForFunction( () => getComputedStyle( document.querySelector( '.wp-color-result' ) ).backgroundColor === 'rgb(51, 102, 153)' );
	await page.focus( '.iris-square-value' );
	await page.keyboard.press( 'ArrowUp' );
	const colour = await page.inputValue( '#test_color' );
	assert.match( colour, /^#[0-9a-f]{6}$/ );
	assert.notStrictEqual( colour, '#336699' );
	await page.focus( '.wp-color-result' );
	await page.keyboard.press( 'Enter' );
	await page.waitForSelector( '.iris-picker', { state: 'hidden' } );

	// By mouse: a click elsewhere closes it.
	await page.click( '.wp-color-result' );
	await page.waitForSelector( '.iris-picker', { state: 'visible' } );
	await page.mouse.click( 700, 5 );
	await page.waitForSelector( '.iris-picker', { state: 'hidden' } );
	console.log( '  ok   colour picker' );

	const first = '#pcga_test_image';
	const second = '#pcga_test_button_image';
	const modal = page.locator( '.media-modal:visible' );
	// An image has no size, so isn't visible, until it loads. Wait for it with waitFor().
	const preview = ( field ) => page.locator( field + '_preview' );
	const choose = async ( field, name, mimeType, buffer ) => {
		await page.click( field + '_button' );
		await modal.waitFor();
		await modal.locator( '.media-menu-item:text-is("Upload files")' ).click();
		await page.locator( 'input[type=file]' ).last().setInputFiles( { name, mimeType, buffer } );
		await modal.locator( '.media-button-select:enabled' ).click();
		await modal.waitFor( { state: 'hidden' } );
	};

	assert.strictEqual( await preview( first ).isVisible(), false );
	assert.strictEqual( await preview( first ).getAttribute( 'src' ), null );
	console.log( '  ok   no preview without an image' );

	await page.click( first + '_button' );
	await modal.waitFor();
	assert.strictEqual( await modal.locator( '.media-frame-title h1' ).innerText(), 'Upload an image' );
	assert.strictEqual( await modal.locator( '.media-button-select' ).innerText(), 'Use image' );
	await page.keyboard.press( 'Escape' );
	await modal.waitFor( { state: 'hidden' } );
	console.log( '  ok   media window' );

	// A screenshot is big enough to have a thumbnail.
	await choose( second, 'large.png', 'image/png', await page.screenshot() );
	assert.strictEqual( await page.inputValue( first ), '' );
	assert.match( await page.inputValue( second ), /^\d+$/ );
	assert.match( await preview( second ).getAttribute( 'src' ), /\/large.*\.png$/ );
	await preview( second ).waitFor();
	assert.strictEqual( await preview( first ).isVisible(), false );
	console.log( '  ok   image goes into the field that was clicked last' );

	const small = await page.screenshot( { clip: { x: 0, y: 0, width: 20, height: 20 } } );
	await choose( first, 'small.png', 'image/png', small );
	assert.match( await preview( first ).getAttribute( 'src' ), /\/small\.png$/ );
	assert.notStrictEqual( await page.inputValue( first ), await page.inputValue( second ) );
	console.log( '  ok   image without a thumbnail' );

	await page.click( first + '_delete' );
	assert.strictEqual( await page.inputValue( first ), '' );
	assert.strictEqual( await preview( first ).isVisible(), false );
	assert.strictEqual( await preview( first ).getAttribute( 'src' ), null );
	assert.match( await page.inputValue( second ), /^\d+$/ );
	await preview( second ).waitFor();
	console.log( '  ok   remove image' );

	await choose( first, 'again.png', 'image/png', small );
	await preview( first ).waitFor();
	console.log( '  ok   preview returns after removing an image' );

	await choose( first, 'notes.pdf', 'application/pdf', Buffer.from( '%PDF-1.4\n%%EOF\n' ) );
	assert.match( await page.inputValue( first ), /^\d+$/ );
	assert.strictEqual( await preview( first ).isVisible(), false );
	assert.strictEqual( await preview( first ).getAttribute( 'src' ), null );
	console.log( '  ok   no preview for a file that is not an image' );

	await page.fill( '#google_analytics_id', 'G-ABC123' );
	await page.click( 'input[name=Submit]' );
	await page.waitForURL( /settings-updated/ );
	assert.strictEqual( await page.inputValue( '#google_analytics_id' ), 'G-ABC123' );
	assert.strictEqual( await page.inputValue( '#test_color' ), colour );
	console.log( '  ok   save settings' );

	await page.click( '.nav-tab:text-is("Extra")' );
	assert.strictEqual( await page.locator( 'script[src*="settings.js"], script[src*="color-picker"], script[src*="media-editor"]' ).count(), 0 );
	console.log( '  ok   no extra scripts on a tab that needs none' );
	await page.fill( '#test_extra', 'hello' );
	await page.click( 'input[name=Submit]' );
	await page.waitForURL( /settings-updated/ );
	assert.strictEqual( await page.inputValue( '#test_extra' ), 'hello' );
	await page.click( '.nav-tab >> nth=0' );
	assert.strictEqual( await page.inputValue( '#google_analytics_id' ), 'G-ABC123' );
	console.log( '  ok   saving one tab keeps the others' );

	await page.click( '.nav-tab:text-is("Image")' );
	assert.strictEqual( await page.locator( 'script[src*="color-picker"]' ).count(), 0 );
	await page.click( '#pcga_test_only_image_button' );
	await modal.waitFor();
	console.log( '  ok   image field on a tab without a colour field' );

	const visitor = await ( await browser.newContext() ).newPage();
	visitor.on( 'pageerror', ( e ) => errors.push( e.message ) );
	const requests = [];
	await visitor.route( /googletagmanager/, ( route ) => {
		requests.push( route.request().url() );
		route.fulfill( { contentType: 'text/javascript', body: '' } );
	} );
	await visitor.goto( url + '/' );
	assert.deepStrictEqual( requests, [ 'https://www.googletagmanager.com/gtag/js?id=G-ABC123' ] );
	const commands = await visitor.evaluate( () => window.dataLayer.map( ( command ) => Array.from( command ) ) );
	assert.strictEqual( commands[ 0 ][ 0 ], 'js' );
	assert.deepStrictEqual( commands[ 1 ], [ 'config', 'G-ABC123' ] );
	console.log( '  ok   tag loads for visitors' );

	await page.goto( url + '/wp-admin/options-general.php?page=pc_google_analytics_settings' );
	await page.check( '#wait_for_consent' );
	await page.click( 'input[name=Submit]' );
	await page.waitForURL( /settings-updated/ );
	const consent = () => visitor.evaluate( () => window.dataLayer.map( ( command ) => Array.from( command ) )
		.filter( ( command ) => command[ 0 ] !== 'js' )
		.map( ( command ) => [ command[ 1 ], command[ 2 ] && command[ 2 ].analytics_storage, command[ 2 ] && command[ 2 ].ad_storage ] ) );
	const denied = [ [ 'default', 'denied', 'denied' ], [ 'G-ABC123', undefined, undefined ] ];
	await visitor.goto( url + '/' );
	assert.deepStrictEqual( await consent(), denied );

	// The WP Consent API allows everything until a banner sets a consent type.
	await visitor.addInitScript( () => {
		window.allowed = [ 'statistics', 'marketing' ];
		window.wp_has_consent = ( category ) => window.allowed.includes( category );
	} );
	await visitor.goto( url + '/' );
	assert.deepStrictEqual( await consent(), denied );
	await visitor.evaluate( () => {
		window.wp_consent_type = 'optin';
		window.allowed = [];
		document.dispatchEvent( new CustomEvent( 'wp_consent_type_defined' ) );
		window.allowed = [ 'statistics' ];
		document.dispatchEvent( new CustomEvent( 'wp_listen_for_consent_change' ) );
	} );
	assert.deepStrictEqual( await consent(), [ ...denied, [ 'update', 'denied', 'denied' ], [ 'update', 'granted', 'denied' ] ] );
	console.log( '  ok   tag waits for consent' );

	assert.deepStrictEqual( errors, [] );
	console.log( '  ok   no script errors' );
	await browser.close();
} )().catch( ( e ) => {
	console.log( '  FAIL browser: ' + e.message );
	process.exit( 1 );
} );
