<?php
define( 'WP_CACHE', true );

/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'LmpuLFqQiMhunD' );

/** Database username */
define( 'DB_USER', 'LmpuLFqQiMhunD' );

/** Database password */
define( 'DB_PASSWORD', 'y5LDndbRFUJ0l9' );

/** Database hostname */
define( 'DB_HOST', 'localhost:3306' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          ' >VqdjxpV_;.%z,4Ah9_#ny %3s<5-_Z_KvZ2VD7jg<M*a0h9@sh*D&`,S<d:4|=' );
define( 'SECURE_AUTH_KEY',   'F4qto#5wi]Eddq(Vmhnt~@P~IOF^P>[p9>0i>k~o]c#y;FEmC.t=k,+b`R]VIaYF' );
define( 'LOGGED_IN_KEY',     '+snQRm5GZ{#mT8;7jkKd(JR&u+ABpQZH )Xsm9X~oJM]&W6ZDqyv@Q>Tb|i?4wXA' );
define( 'NONCE_KEY',         '_DXm;9b+CY,(nQ3&`_1Tx! 7sgj*E( ~CXs`K8KAbS(A+~ib|@W~~0y-agwDl1hy' );
define( 'AUTH_SALT',         'Dn2/S6n2[eYJam^G7~=(5,_j^U)>*@Yk4es3IrAp`Z5|2u?)Gx7u4tczM]#7!UJg' );
define( 'SECURE_AUTH_SALT',  'Zk8LcQ;Y* N&jH6t!Lo>BO: kGli;N0W#lA1odw|l94$4X=7a-@y 5v@rb011ey;' );
define( 'LOGGED_IN_SALT',    '1-5D l%qZKvA6s$PIe7V3<lZ@!wgPIDC25zoXwGmb6J[NbM_nlfRWzT%h-UX$Cp;' );
define( 'NONCE_SALT',        '2hdZSv:ZP:@%goo~IT<Cfe;u(M/PqA l*.>R<+,&aQ#?V[$1^H)5v4Za5J2SZ6*$' );
define( 'WP_CACHE_KEY_SALT', 'bup]/o)AbTLXK+?fnk=1]Gnj2oex}s#>1mF#d1J0KEYS2(2mP)FWo-{9K3huy*7B' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
