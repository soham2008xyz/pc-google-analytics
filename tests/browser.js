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
	assert.strictEqual( await page.locator( 'nav.nav-tab-wrapper .nav-tab' ).count(), 2 );
	for ( const name of [ 'Disable Tracking', 'color', 'select_multi' ] ) {
		assert.strictEqual( await page.getByLabel( name, { exact: true } ).count(), 1, name );
	}
	console.log( '  ok   headings, labels and descriptions' );

	await page.click( '.color' );
	await page.waitForSelector( '.colorpicker .farbtastic', { state: 'visible' } );
	await page.mouse.click( 700, 5 );
	await page.waitForSelector( '.colorpicker', { state: 'hidden' } );
	console.log( '  ok   colour picker' );

	await page.click( '.image_upload_button' );
	await page.waitForSelector( '.media-modal', { state: 'visible' } );
	await page.keyboard.press( 'Escape' );
	await page.waitForSelector( '.media-modal', { state: 'hidden' } );
	console.log( '  ok   media window' );

	await page.evaluate( () => {
		document.querySelector( '.image_data_field' ).value = '7';
	} );
	await page.click( '.image_delete_button' );
	assert.strictEqual( await page.inputValue( '.image_data_field' ), '' );
	assert.strictEqual( await page.locator( '.image_preview' ).count(), 0 );
	console.log( '  ok   remove image' );

	await page.fill( '#google_analytics_id', 'G-ABC123' );
	await page.click( 'input[name=Submit]' );
	await page.waitForURL( /settings-updated/ );
	assert.strictEqual( await page.inputValue( '#google_analytics_id' ), 'G-ABC123' );
	console.log( '  ok   save settings' );

	await page.click( '.nav-tab:text-is("Extra")' );
	await page.fill( '#test_extra', 'hello' );
	await page.click( 'input[name=Submit]' );
	await page.waitForURL( /settings-updated/ );
	assert.strictEqual( await page.inputValue( '#test_extra' ), 'hello' );
	await page.click( '.nav-tab >> nth=0' );
	assert.strictEqual( await page.inputValue( '#google_analytics_id' ), 'G-ABC123' );
	console.log( '  ok   saving one tab keeps the others' );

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

	assert.deepStrictEqual( errors, [] );
	console.log( '  ok   no script errors' );
	await browser.close();
} )().catch( ( e ) => {
	console.log( '  FAIL browser: ' + e.message );
	process.exit( 1 );
} );
