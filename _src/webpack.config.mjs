// Webpack 5 Config

import path from 'path';
import MiniCssExtractPlugin from 'mini-css-extract-plugin';
import StylelintPlugin from 'stylelint-webpack-plugin';
import CopyPlugin from 'copy-webpack-plugin';
import { CleanWebpackPlugin } from 'clean-webpack-plugin';
import ImageMinimizerPlugin from 'image-minimizer-webpack-plugin';
import { WebpackManifestPlugin } from 'webpack-manifest-plugin';
import RemoveEmptyScriptsPlugin from 'webpack-remove-empty-scripts';
import { fileURLToPath } from 'url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const options = {
    // Le webp genere garde le nom de sa source (partage.jpg) : sans cette
    // correction il ecraserait l'entree de l'original dans le manifeste.
    map: f => {
        if (f.path.endsWith('.webp') && !f.name.endsWith('.webp')) {
            f.name = f.name.replace(/\.[^.]+$/, '.webp');
        }
        return f;
    }
};

// ENV
const devMode = process.env.NODE_ENV !== 'production';

let config = {
    mode: devMode ? "development" : "production",

    watchOptions: {
        ignored: ["node_modules/**"]
    },

    devtool: devMode ? "source-map" : false,

    entry: {
        app: [
            './js/app.js',
            './less/app.less'
        ]
    },

    output: {
        path: path.resolve(__dirname, '../dist'),
        publicPath: '',
        filename: devMode ? '[name].js' : '[name]-[contenthash].js',
        assetModuleFilename: devMode ? '[name][ext][query]' : '[name]-[contenthash][ext][query]'
    },

    module: {
        rules: [

            // STYLES
            {
                test: /\.(le|c)ss$/,
                use: [
                    MiniCssExtractPlugin.loader,
                    {
                        loader: 'css-loader',
                        options: {
                            sourceMap: devMode ? true : false
                        }
                    },
                    {
                        loader: 'postcss-loader'
                    },
                    {
                        loader: 'less-loader',
                        options: {
                            sourceMap: devMode ? true : false,
                            lessOptions: {
                                // Less 4.7+ deprecie la variable nue dans un prelude d'at-rule
                                // (@media @mobile) au profit de @media @{mobile}. On ne peut pas
                                // suivre : postcss-less, dont depend stylelint, ne sait pas parser
                                // l'interpolation a cet endroit et abandonne le fichier entier
                                // (shellscape/postcss-less#180). On tait donc la deprecation.
                                quietDeprecations: true
                            }
                        }
                    },
                ]
            },

            // FONTS - IMAGES
            {
                test: /\.(jpe?g|png|gif|svg|woff(2)?)$/i,
                type: "asset/resource"
            }
        ]
    },

    optimization: {
        minimizer: [

            // sharp (libvips) et svgo plutot qu'imagemin : les binaires d'imagemin
            // (optipng, jpegtran, cwebp) ne sont livres qu'en x86_64 et ne tournent
            // plus sans Rosetta, absent de macOS 27.
            !devMode ? new ImageMinimizerPlugin({
                minimizer: [
                    {
                        implementation: ImageMinimizerPlugin.sharpMinify,
                        options: {
                            encodeOptions: {
                                jpeg: { quality: 90, mozjpeg: true },
                                png: { compressionLevel: 9, adaptiveFiltering: true },
                                gif: { interFrameMaxError: 0 },
                            },
                        },
                    },
                    {
                        implementation: ImageMinimizerPlugin.svgoMinify,
                        options: {
                            encodeOptions: {
                                plugins: ['preset-default'],
                            },
                        },
                    },
                ],

                generator: [
                    {
                        type: "asset",
                        // sharp rasteriserait les SVG : on ne genere le webp que pour les bitmaps
                        filter: (source, sourcePath) => !/\.svg$/i.test(sourcePath),
                        implementation: ImageMinimizerPlugin.sharpGenerate,
                        options: {
                            encodeOptions: { webp: { quality: 100 } },
                        }
                    },

                    {
                        preset: "webp",
                        implementation: ImageMinimizerPlugin.sharpGenerate,
                        options: {
                            encodeOptions: { webp: { quality: 100 } },
                        }
                    }
                ],

                deleteOriginalAssets: false,

            })  : '...',
        ]
    },

    plugins: [
        new CleanWebpackPlugin(),
        new RemoveEmptyScriptsPlugin(),
        new MiniCssExtractPlugin({
            filename: devMode ? '[name].css' : '[name]-[contenthash].css',
        }),

        new StylelintPlugin({
            configFile: '.stylelintrc.js',
            context: 'less',
            files: '*.less',
            failOnError: false,
            quiet: false,
            emitErrors: true
        }),

        new CopyPlugin({
            patterns: [
                {
                    from: './img/*',
                    to: devMode ? '[name][ext]' : '[name]-[contenthash][ext]'
                }/*,
                {
                    from: './lib/*',
                    to: '[name][ext]'
                }*/
            ],
            options: {
                concurrency: 100
            },
        }),

        new WebpackManifestPlugin(options)
    ].filter(Boolean)
};

export default config;