<?php
/**
 *
 *    Copyright (C) 2002-2025 NekoYuzu (MlgmXyysd) All Rights Reserved.
 *    Copyright (C) 2013-2025 MeowCat Studio All Rights Reserved.
 *    Copyright (C) 2020-2025 Meow Mobile All Rights Reserved.
 *
 */

/**
 *
 * ZTE 5G Mobile Wi-Fi U60 Pro MU5250 Debug Port Enabler (openadb)
 *
 * Environment requirement:
 *   - PHP 8.0+
 *   - Curl Extension
 *
 * @author MlgmXyysd
 * @version 1.0
 *
 * All copyright in the software is not allowed to be deleted
 * or changed without permission.
 *
 */

/***********************
 *    Configs Start    *
 ***********************/

// Gateway address
$Gateway = "192.168.0.1";

// Admin password
$Password = "";

// Cookie file for session handling
$CookieFile = tempnam(sys_get_temp_dir(), 'zte_cookie_');

/*********************
 *    Configs End    *
 *********************/

/***************************************
 *               WARNING               *
 *    Do NOT modify the codes below    *
 *               WARNING               *
 ***************************************/

/*************************
 *    Functions Start    *
 *************************/

/**
 * Curl HTTP wrapper function
 * @param  $url      string  required  Target url
 * @param  $method   string  required  Request method
 * @param  $fields   array   optional  Request body
 * @param  $header   array   optional  Request header
 * @param  $useForm  bool    optional  Treat request body as urlencoded form
 * @return           array             Curl response
 * @author NekoYuzu (MlgmXyysd)
 * @date   2025/06/05 19:07:05
 */

function http(string $url, string $method, array|string $fields = array(), array $header = array(), bool $useForm = false): array
{
	global $CookieFile;
	
	// Add default headers including CSRF token and User-Agent
	$defaultHeaders = [
		"User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
		"Content-Type: application/json",
		"Accept: application/json, text/javascript, */*; q=0.01",
		"X-Requested-With: XMLHttpRequest",
		"Referer: http://192.168.0.1/"
	];
	
	// Merge default headers with custom headers
	$header = array_merge($defaultHeaders, $header);
	
	if ($useForm) {
		$fields = http_build_query($fields);
	} else {
		$fields = json_encode($fields);
	}
    $curl = curl_init();
    curl_setopt_array($curl, array(
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => "",
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_SSL_VERIFYHOST => false,
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_TIMEOUT => 15,
		CURLOPT_CUSTOMREQUEST => $method,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_POST => $method == "POST",
		CURLOPT_POSTFIELDS => $fields,
		CURLOPT_HTTPHEADER => $header,
		// Enable cookie handling
		CURLOPT_COOKIEJAR => $CookieFile,
		CURLOPT_COOKIEFILE => $CookieFile,
		CURLOPT_FOLLOWLOCATION => true
    ));

    echo "[DEBUG] Request URL: $url\n";
    echo "[DEBUG] Request Method: $method\n";
    echo "[DEBUG] Request Headers: " . implode(", ", $header) . "\n";
    echo "[DEBUG] Request Body: $fields\n";

    $response = curl_exec($curl);
    $info = curl_getinfo($curl);
    $info["errno"] = curl_errno($curl);
    $info["error"] = curl_error($curl);
    $info["request"] = $fields;
    $info["response"] = $response;
    
    echo "[DEBUG] Response Code: " . $info["http_code"] . "\n";
    echo "[DEBUG] Response Body: " . $response . "\n";
    echo "[DEBUG] Curl Error: " . $info["error"] . " (Error No: " . $info["errno"] . ")\n";
    
    curl_close($curl);
    return $info;
}

/**
 * HTTP POST wrapper
 * @param  $_api     string  required  Target url
 * @param  $data     array   optional  Request body
 * @param  $header   array   optional  Request header
 * @param  $useForm  bool    optional  Treat request body as urlencoded form
 * @return           array             Curl response
 * @return           false             Response code is not HTTP 200 OK
 * @author NekoYuzu (MlgmXyysd)
 * @date   2025/06/05 19:08:23
 */

function postApi(string $_api, array $data = array(), array $header = array(), bool $useForm = false): array|false
{
    echo "[DEBUG] Calling postApi with URL: $_api\n";
    $response = http($_api, "POST", $data, $header, $useForm);
    
    if ($response["http_code"] != 200) {
        echo "[DEBUG] postApi failed: HTTP code " . $response["http_code"] . "\n";
        // Try to handle 302 redirects or other common errors
        if ($response["http_code"] == 302 || $response["http_code"] == 301) {
            echo "[DEBUG] Redirect detected, trying again...\n";
            // Try again with follow location already enabled
            $response = http($_api, "POST", $data, $header, $useForm);
        }
        return false;
    }
    
    $json_response = json_decode($response["response"], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "[DEBUG] JSON decode error: " . json_last_error_msg() . "\n";
        echo "[DEBUG] Raw response: " . $response["response"] . "\n";
    }
    
    return $json_response;
}

/***********************
 *    Functions End    *
 ***********************/

/********************
 *    Main Logic    *
 ********************/

// First, try to get the session cookies by making a GET request to the main page
echo "[DEBUG] Initializing session by visiting main page...\n";
http("http://" . $Gateway . "/", "GET");

$sault = postApi("http://" . $Gateway . "/ubus/?t=" . floor(microtime(true) * 1000), array(
	array(
		"jsonrpc" => "2.0",
		"id" => 1,
		"method" => "call",
		"params" => array(
			"00000000000000000000000000000000",
			"zwrt_web",
			"web_login_info",
			array(""=>"")
		)
	)
));

if (!$sault || isset($sault[0]["error"]) || !isset($sault[0]["result"][1]["zte_web_sault"])) {
	echo("Failed to fetch sault: " . PHP_EOL);
	var_dump($sault);
	exit();
}

$sault = $sault[0]["result"][1]["zte_web_sault"];

$_password = strtoupper(hash("sha256", strtoupper(hash("sha256", $Password)) . $sault));

$session = postApi("http://" . $Gateway . "/ubus/?t=" . floor(microtime(true) * 1000), array(
	array(
		"jsonrpc" => "2.0",
		"id" => 2,
		"method" => "call",
		"params" => array(
			"00000000000000000000000000000000",
			"zwrt_web",
			"web_login",
			array(
				"password" => $_password
			)
		)
	)
));

if (!$session || isset($session[0]["error"]) || !isset($session[0]["result"][1]["ubus_rpc_session"])) {
	echo("Failed to log in: " . PHP_EOL);
	var_dump($session);
	exit();
}

$session = $session[0]["result"][1]["ubus_rpc_session"];

var_dump(postApi("http://" . $Gateway . "/ubus/?t=" . floor(microtime(true) * 1000), array(
	array(
		"jsonrpc" => "2.0",
		"id" => 3,
		"method" => "call",
		"params" => array(
			$session,
			"zwrt_bsp.usb",
			"set",
			array(
				"mode" => "debug"
			)
		)
	)
)));

// Clean up cookie file
if (file_exists($CookieFile)) {
    unlink($CookieFile);
}