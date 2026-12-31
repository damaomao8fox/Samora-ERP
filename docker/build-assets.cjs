'use strict';
const fs = require('node:fs');
const path = require('node:path');
const sass = require('sass');
const webpack = require('webpack');
fs.mkdirSync('public/css', {recursive: true});
const scss = fs.readFileSync('resources/sass/app.scss', 'utf8');
const result = sass.renderSync({
  // Identical entrypoint as webpack.mix.js; resolve webpack's tilde convention.
  data: '$fa-font-path: "../fonts/vendor/font-awesome";\n' + scss.replace(/(["'])~bootstrap\//g, '$1bootstrap/'),
  includePaths: [path.resolve('resources/sass'), path.resolve('node_modules'), process.cwd()],
  outputStyle: 'compressed',
});
fs.writeFileSync('public/css/app.css', result.css);
const compiler = webpack({
  mode: 'production', devtool: false, entry: './resources/js/app.js',
  output: {path: path.resolve('public/js'), filename: 'app.js'},
});
compiler.run((error, stats) => {
  if (error || stats.hasErrors()) {
    console.error(error || stats.toString({all: false, errors: true}));
    process.exitCode = 1;
  }
  compiler.close((closeError) => {
    if (closeError) { console.error(closeError); process.exitCode = 1; }
  });
});
