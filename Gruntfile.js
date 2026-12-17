module.exports = function( grunt ) {

	grunt.initConfig( {

		less: {
			build: {
				options: {
					compress: true,
				},
				files: {
					'assets/css/public.css': 'assets/css/source/public.less',
					'assets/css/admin.css': 'assets/css/source/admin.less',
					'assets/css/output.css': 'assets/css/source/output.less',
				},
			},
		},

		uglify: {
			options: { mangle: false },
			business_hours: {
				files: [
					{
						expand: true,
						cwd: 'assets/js',
						src: [ '**/*.js', '!**/*.min.js' ],
						dest: 'assets/js',
						ext: '.min.js',
					},
				],
			},
		},

		wp_readme_to_markdown: {
			readme: {
				files: {
					'readme.md': 'readme.txt',
				},
			},
		},
	} );

	grunt.loadNpmTasks( 'grunt-contrib-less' );
	grunt.loadNpmTasks( 'grunt-contrib-uglify' );
	grunt.loadNpmTasks( 'grunt-wp-readme-to-markdown' );

	// `gktools build` runs the default task, so it must finish rather than watch.
	grunt.registerTask( 'default', [ 'less', 'uglify', 'wp_readme_to_markdown' ] );
};
