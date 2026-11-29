<?php
// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.

// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

function getGlobalOptions() {
	// Read information
	$conf_file = '/var/www/conf/phpgiftreg.conf';
	$mysql_conn_string = "mysql:host=mariadb;dbname=giftreg";
	$mysql_username = "giftreg";
	$mysql_password = "cn3Malk";
	if (file_exists($conf_file)) {
		$ini_file = parse_ini_file($conf_file);
		if (isset($ini_file['mysql_conn_string'])) {
			$mysql_conn_string = $ini_file['mysql_conn_string'];
		}
		if (isset($ini_file['mysql_username'])) {
			$mysql_username = $ini_file['mysql_username'];
		}
		if (isset($ini_file['mysql_password'])) {
			$mysql_password = $ini_file['mysql_password'];
		}
	}
	// Proxy (forward-auth) settings can also come from the conf file, e.g.
	//   proxy_auth_enabled = 1
	//   proxy_auth_secret = "YOUR_SECRET_HERE"
	$proxy = array(
		"proxy_auth_enabled" => 0,
		"proxy_auth_user_header" => "Remote-User",
		"proxy_auth_name_header" => "Remote-Name",
		"proxy_auth_secret_header" => "X-Proxy-Auth-Secret",
		"proxy_auth_secret" => "",
		"proxy_auth_trusted_proxies" => "",
		"proxy_auth_sync_fullname" => 0,
		"proxy_auth_logout_url" => "",
	);
	if (isset($ini_file)) {
		foreach ($proxy as $k => $v) {
			if (isset($ini_file[$k])) {
				$proxy[$k] = $ini_file[$k];
			}
		}
	}

	return array(
		/* The PDO connection string.
			http://www.php.net/manual/en/pdo.connections.php
		*/
		"pdo_connection_string" => $mysql_conn_string,

		/* The database username and password. */
		"pdo_username" => $mysql_username,
		"pdo_password" => $mysql_password,

		/* The maximum number of days before an event which produces a notification. */
		"event_threshold" => "60",

		/* Upcoming events this many days away or fewer are highlighted on the home page. */
		"event_urgent_days" => 7,

		/* Whether or not requesting to shop for someone is immediately approved. 
			0 = auto-approve,
			1 = require approval
		*/
		"shop_requires_approval" => 0,

		/* Whether or not requesting a new account is immediately approved.
			0 = auto-approve,
			1 = require administrator approval
		*/
		"newuser_requires_approval" => 1,

		/* Do not allow new user to choose family
			0 = allow new user to choose family
			1 or more = default family
		*/
		"newuser_default_family" => 1,

		/* Automatically make family members shoppers for each other
			0 = manual connections
			1 = auto connect family members
		*/
		"auto_connect_family_members" => 1,

		/* Whether or not whom an item is reserved/bought by is hidden. */
		"anonymous_purchasing" => 0,

		/* The number of your items that show on each page. */
		"items_per_page" => 10,

        /* The number of unread messages to show per page on the home page */
        "messages_per_page" => 3,

		/* The e-mail From: header. */
		"email_from" => "wishlist@erdelynet.com",

		/* The e-mail Reply-To: header. */
		"email_reply_to" => "wishlist@erdelynet.com",

		/* The e-mail X-Mailer header. */
		"email_xmailer" => "PHP/" . phpversion(),

		/* Application name. */
		"app_name" => "Gift Wishlist",

		/* Whether or not to show brief blurbs in certain spots which describe how 
			features work.
			0 = don't help text,
			1 = show help text
		*/
		"show_helptext" => 1,

		/* Whether or not clicking the Archive Item link requires a JavaScript-based
			confirmation.
			0 = don't show confirmation,
			1 = show confirmation
		*/
		"confirm_item_archives" => 1,

		/* Whether or not clicking the Delete Item link requires a JavaScript-based
			confirmation.
			0 = don't show confirmation,
			1 = show confirmation
		*/
		"confirm_item_deletes" => 1,

		/* Whether or not to allow multiple quantities of an item. */
		"allow_multiples" => 1,

		/* This is prefixed to all currency values, set it as appropriate for your currency. */
		"currency_symbol" => "$",	// US or other dollars      
		//"currency_symbol" => "&#163;",	// Pound (£) symbol
		//"currency_symbol" => "&#165;",	// Yen
		//"currency_symbol" => "&#8364;",	// Euro
		//"currency_symbol" => "&euro;",	// Euro alternative

		/* The date format used in DateTime::format()
			http://php.net/manual/en/function.date.php */
		"date_format" => "m/d/Y",

		/* If this is set to something other than "" then phpgiftreg will expect that
			string to prefix all tables in this installation.  Useful for running
			multiple phpgiftreg installations in the same MySQL database.
		*/
		"table_prefix" => "",
		//"table_prefix" => "gift_",		// all tables must be prefixed by `gift_'

		/* Whether or not your own events show up on the home page.
			0 = don't show my own events,
			1 = show my own events
		*/
		"show_own_events" => 1,

		/* The length of random generated passwords. */
		"password_length" => 8,

		/* Whether or not to hide the price when it's $0.00.
			0 = don't hide it,
			1 = hide it
		*/
		"hide_zero_price" => 0,

		/* Default raking
			This is the default rankings list:
			5 = I'd love to get this
			4 = I would really, really like this
			3 = Would make me happy
			2 = Would be nice to have
			1 = Wouldn't mind it
		*/
		"default_ranking" => 3,

		/* Default category
			This is the default categories list:
			1  = Miscellaneous
			2  = Music
			3  = Video Games
			4  = Clothing
			5  = Movies/DVD
			6  = Gift Certificates
			7  = Hobbies
			8  = Household
			9  = Electronics
			10 = Ornaments/Figurines
			11 = Automotive
			12 = Toys
			13 = Jewelry
			14 = Computer
			15 = Games
			16 = Tools
			17 = Books
		*/
		"default_category" => 1,

		/* Whether or not to hash passwords.  Your version of MySQL may or may not
			support it.
			"MD5" = use MySQL's MD5() function,
			"SHA1" = use MySQL's SHA1() function,
			"" = use nothing (store passwords in plaintext).
			If you switch this on, you're going to need to do a
				UPDATE users SET password = MD5(password)
			on your database to convert the passwords.  This operation is NON-REVERSIBLE!
		*/
		"password_hasher" => "SHA1",

		/* Whether or not to allow image uploads.  If on, the next option must point to
			a valid subdirectory that is writeable by the web server.  The setup.php
			script will confirm this.
			0 = don't allow images,
			1 = allow images
		*/
		"allow_images" => 1,

		/* The *sub*-directory we we can store item images.  If you don't want to
			allow images to be attached to items, leave this variable empty ("").
			Trailing / is optional.
		*/
		"image_subdir" => "item_images",
		
		/* The number of minutes in between subscription notifications so the subscribers
			don't get flooded with updates.
		*/
		"notify_threshold_minutes" => 60,

		/* Reverse-proxy single sign-on (Caddy forward_auth + Authelia/Authentik).
			When enabled and the proxy sends the user header, the user whose
			users.username matches it is logged in automatically. Without the
			header, the normal username/password login is used.
			0 = off, 1 = on
		*/
		"proxy_auth_enabled" => $proxy["proxy_auth_enabled"],

		/* Header names. Authelia: Remote-User / Remote-Name.
			Authentik: X-authentik-username / X-authentik-name. */
		"proxy_auth_user_header" => $proxy["proxy_auth_user_header"],
		"proxy_auth_name_header" => $proxy["proxy_auth_name_header"],

		/* The user header is only trusted if the request can be proven to come
			from the proxy. Configure at least one of these (the secret is
			recommended); with neither set, proxy login stays off.
			- proxy_auth_secret: Caddy must send this value in
			  proxy_auth_secret_header on every request.
			- proxy_auth_trusted_proxies: comma-separated IPs/CIDRs that
			  REMOTE_ADDR must be in (e.g. "172.18.0.0/16"). Only useful if PHP
			  sees the proxy's address, i.e. Caddy reverse_proxies to a separate
			  web server rather than talking to php-fpm itself. */
		"proxy_auth_secret_header" => $proxy["proxy_auth_secret_header"],
		"proxy_auth_secret" => $proxy["proxy_auth_secret"],
		"proxy_auth_trusted_proxies" => $proxy["proxy_auth_trusted_proxies"],

		/* 1 = overwrite users.fullname with the proxy's name header at login. */
		"proxy_auth_sync_fullname" => $proxy["proxy_auth_sync_fullname"],

		/* Where "Logout" goes for proxy-authenticated users, so they're signed
			out of the identity provider too (otherwise they'd just be logged
			straight back in). e.g. "https://auth.example.com/logout".
			Leave empty to only end the wishlist session. */
		"proxy_auth_logout_url" => $proxy["proxy_auth_logout_url"]
	);
}
?>
