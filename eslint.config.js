const js = require( '@eslint/js' );

module.exports = [
	{ ignores: [ '**/*.min.js', 'vendor/', 'dist/' ] },
	js.configs.recommended,
	{
		rules: {
			eqeqeq: 'error',
		},
	},
	{
		// Uglify does not convert newer syntax, so browsers get it as written.
		files: [ 'assets/js/**/*.js' ],
		languageOptions: {
			ecmaVersion: 2015,
			sourceType: 'script',
			globals: { window: 'readonly', document: 'readonly', jQuery: 'readonly', wp: 'readonly' },
		},
		rules: {
			strict: [ 'error', 'function' ],
		},
	},
	{
		files: [ '*.js', 'tests/**/*.js' ],
		languageOptions: {
			sourceType: 'commonjs',
			globals: { console: 'readonly', process: 'readonly' },
		},
	},
	{
		// Parts of this file run in the page.
		files: [ 'tests/browser.js' ],
		languageOptions: {
			globals: { window: 'readonly', document: 'readonly' },
		},
	},
];
