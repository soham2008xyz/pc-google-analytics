/* jshint node:true */
module.exports = function( grunt ){
	'use strict';

	grunt.initConfig({
		// Minify .js files.
		uglify: {
			options: {
				preserveComments: 'some'
			},
			jsfiles: {
				files: [{
					expand: true,
					cwd: 'assets/js/',
					src: [
						'*.js',
						'!*.min.js'
					],
					dest: 'assets/js/',
					ext: '.min.js'
				}]
			}
		},

		// Minify again when a script changes.
		watch: {
			js: {
				files: [
					'assets/js/*.js',
					'!assets/js/*.min.js'
				],
				tasks: ['uglify']
			}
		}
	});

	grunt.loadNpmTasks( 'grunt-contrib-uglify' );
	grunt.loadNpmTasks( 'grunt-contrib-watch' );

	grunt.registerTask( 'default', [ 'uglify' ] );
};
