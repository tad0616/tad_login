<?php

//namespace XoopsModules\Tad_login;

/**
 * This class provides a simple interface for OpenID 1.1/2.0 authentication.
 *
 * It requires PHP >= 5.1.2 with cURL or HTTP/HTTPS stream wrappers enabled.
 *
 * @version     v1.2.0 (2014-01-14)
 * @link        https://code.google.com/p/lightopenid/          Project URL
 * @link        https://github.com/iignatov/LightOpenID         GitHub Repo
 * @author      Mewp <mewp151 at gmail dot com>
 * @copyright   Copyright (c) 2013 Mewp
 * @license     http://opensource.org/licenses/mit-license.php  MIT License
 */
class LightOpenID
{
    public $returnUrl;
    public $required = [];
    public $optional = [];
    public $verify_peer = null;
    public $capath = null;
    public $cainfo = null;
    public $cnmatch = null;
    public $data;
    public $oauth = [];
    private $identity;
    private $claimed_id;
    protected $server;
    protected $version;
    protected $trustRoot;
    protected $aliases;
    protected $identifier_select = false;
    protected $ax = false;
    protected $sreg = false;
    protected $setup_url = null;
    protected $headers = [];
    // 限定 check_authentication 只能送往此主機（由 Tools::verify_openid() 設定）
    public $allowed_server_host = null;
    protected $proxy = null;
    protected $user_agent = 'LightOpenID';
    protected $xrds_override_pattern = null;
    protected $xrds_override_replacement = null;
    protected static $ax_to_sreg = [
        'namePerson/friendly' => 'nickname',
        'contact/email' => 'email',
        'namePerson' => 'fullname',
        'birthDate' => 'dob',
        'person/gender' => 'gender',
        'contact/postalCode/home' => 'postcode',
        'contact/country/home' => 'country',
        'pref/language' => 'language',
        'pref/timezone' => 'timezone',
    ];

    public function __construct($host, $proxy = null)
    {
        $this->set_realm($host);
        $this->set_proxy($proxy);

        $uri = rtrim(preg_replace('#((?<=\?)|&)openid\.[^&]+#', '', $_SERVER['REQUEST_URI']), '?');
        $this->returnUrl = $this->trustRoot . $uri;

        $this->data = ('POST' === $_SERVER['REQUEST_METHOD']) ? $_POST : $_GET;

        if (!function_exists('curl_init') && !in_array('https', stream_get_wrappers())) {
            throw new \ErrorException('You must have either https wrappers or curl enabled.');
        }
    }

    public function __isset($name)
    {
        return in_array($name, ['identity', 'trustRoot', 'realm', 'xrdsOverride', 'mode']);
    }

    public function __set($name, $value)
    {
        switch ($name) {
            case 'identity':
                if (mb_strlen($value = trim((string) $value))) {
                    if (preg_match('#^xri:/*#i', $value, $m)) {
                        $value = mb_substr($value, mb_strlen($m[0]));
                    } elseif (!preg_match('/^(?:[=@+\$!\(]|https?:)/i', $value)) {
                        $value = "http://$value";
                    }
                    if (preg_match('#^https?://[^/]+$#i', $value, $m)) {
                        $value .= '/';
                    }
                }
                $this->$name = $this->claimed_id = $value;
                break;
            case 'trustRoot':
            case 'realm':
                $this->trustRoot = trim($value);
                break;
            case 'xrdsOverride':
                if (is_array($value)) {
                    list($pattern, $replacement) = $value;
                    $this->xrds_override_pattern = $pattern;
                    $this->xrds_override_replacement = $replacement;
                } else {
                    throw new \ErrorException('Invalid value specified for "xrdsOverride".');
                }
                break;
        }
    }

    public function __get($name)
    {
        switch ($name) {
            case 'identity':
                # We return claimed_id instead of identity,
                # because the developer should see the claimed identifier,
                # i.e. what he set as identity, not the op-local identifier (which is what we verify)
                return $this->claimed_id;
            case 'trustRoot':
            case 'realm':
                return $this->trustRoot;
            case 'mode':
                return empty($this->data['openid_mode']) ? null : $this->data['openid_mode'];
        }
    }

    public function set_proxy($proxy)
    {
        if (!empty($proxy)) {
            // When the proxy is a string - try to parse it.
            if (!is_array($proxy)) {
                $proxy = parse_url($proxy);
            }

            // Check if $proxy is valid after the parsing.
            if ($proxy && !empty($proxy['host'])) {
                // Make sure that a valid port number is specified.
                if (array_key_exists('port', $proxy)) {
                    if (!is_int($proxy['port'])) {
                        $proxy['port'] = is_numeric($proxy['port']) ? (int) $proxy['port'] : 0;
                    }

                    if ($proxy['port'] <= 0) {
                        throw new \ErrorException('The specified proxy port number is invalid.');
                    }
                }

                $this->proxy = $proxy;
            }
        }
    }

    /**
     * Checks if the server specified in the url exists.
     *
     * @param $url url to check
     * @return true, if the server exists; false otherwise
     */
    public function hostExists($url)
    {
        if (false === mb_strpos($url, '/')) {
            $server = $url;
        } else {
            $server = @parse_url($url, PHP_URL_HOST);
        }

        if (!$server) {
            return false;
        }

        return !!gethostbynamel($server);
    }

    protected function set_realm($uri)
    {
        $realm = '';

        # Set a protocol, if not specified.
        $realm .= (false === ($offset = mb_strpos($uri, '://'))) ? $this->get_realm_protocol() : '';

        # Set the offset properly.
        $offset = ((false !== $offset) ? $offset + 3 : 0);

        # Get only the root, without the path.
        $realm .= (false === ($end = mb_strpos($uri, '/', $offset))) ? $uri : mb_substr($uri, 0, $end);

        $this->trustRoot = $realm;
    }

    protected function get_realm_protocol()
    {
        if (!empty($_SERVER['HTTPS'])) {
            $use_secure_protocol = ('off' !== $_SERVER['HTTPS']);
        } elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $use_secure_protocol = ('https' === $_SERVER['HTTP_X_FORWARDED_PROTO']);
        } else {
            $use_secure_protocol = false;
        }

        return $use_secure_protocol ? 'https://' : 'http://';
    }

    protected function request_curl($url, $method, $params, $update_claimed_id)
    {
        $params = http_build_query($params, '', '&');
        $curl = curl_init($url . ('GET' === $method && $params ? '?' . $params : ''));
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_USERAGENT, $this->user_agent);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);

        if ('POST' === $method) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-type: application/x-www-form-urlencoded']);
        } else {
            curl_setopt($curl, CURLOPT_HTTPHEADER, ['Accept: application/xrds+xml, */*']);
        }

        if (!empty($this->proxy)) {
            curl_setopt($curl, CURLOPT_PROXY, $this->proxy['host']);

            if (!empty($this->proxy['port'])) {
                curl_setopt($curl, CURLOPT_PROXYPORT, $this->proxy['port']);
            }

            if (!empty($this->proxy['user'])) {
                curl_setopt($curl, CURLOPT_PROXYUSERPWD, $this->proxy['user'] . ':' . $this->proxy['pass']);
            }
        }

        if (null !== $this->verify_peer) {
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, $this->verify_peer);
            if ($this->capath) {
                curl_setopt($curl, CURLOPT_CAPATH, $this->capath);
            }

            if ($this->cainfo) {
                curl_setopt($curl, CURLOPT_CAINFO, $this->cainfo);
            }
        }

        if ('POST' === $method) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $params);
        } elseif ('HEAD' === $method) {
            curl_setopt($curl, CURLOPT_HEADER, true);
            curl_setopt($curl, CURLOPT_NOBODY, true);
        } else {
            curl_setopt($curl, CURLOPT_HEADER, true);
            curl_setopt($curl, CURLOPT_HTTPGET, true);
        }
        $response = curl_exec($curl);

        if ('HEAD' === $method && 405 == curl_getinfo($curl, CURLINFO_HTTP_CODE)) {
            curl_setopt($curl, CURLOPT_HTTPGET, true);
            $response = curl_exec($curl);
            $response = mb_substr($response, 0, mb_strpos($response, "\r\n\r\n"));
        }

        if ('HEAD' === $method || 'GET' === $method) {
            $header_response = $response;

            # If it's a GET request, we want to only parse the header part.
            if ('GET' === $method) {
                $header_response = mb_substr($response, 0, mb_strpos($response, "\r\n\r\n"));
            }

            $headers = [];
            foreach (explode("\n", $header_response) as $header) {
                $pos = mb_strpos($header, ':');
                if (false !== $pos) {
                    $name = mb_strtolower(trim(mb_substr($header, 0, $pos)));
                    $headers[$name] = trim(mb_substr($header, $pos + 1));
                }
            }

            if ($update_claimed_id) {
                # Update the claimed_id value in case of redirections.
                $effective_url = curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
                # Ignore the fragment (some cURL versions don't handle it well).
                if (strtok($effective_url, '#') != strtok($url, '#')) {
                    $this->identity = $this->claimed_id = $effective_url;
                }
            }

            if ('HEAD' === $method) {
                return $headers;
            }
            $this->headers = $headers;
        }

        if (curl_errno($curl)) {
            throw new \ErrorException(curl_error($curl), curl_errno($curl));
        }

        return $response;
    }

    protected function parse_header_array($array, $update_claimed_id)
    {
        $headers = [];
        foreach ($array as $header) {
            $pos = mb_strpos($header, ':');
            if (false !== $pos) {
                $name = mb_strtolower(trim(mb_substr($header, 0, $pos)));
                $headers[$name] = trim(mb_substr($header, $pos + 1));

                # Following possible redirections. The point is just to have
                # claimed_id change with them, because the redirections
                # are followed automatically.
                # We ignore redirections with relative paths.
                # If any known provider uses them, file a bug report.
                if ('location' === $name && $update_claimed_id) {
                    if (0 === mb_strpos($headers[$name], 'http')) {
                        $this->identity = $this->claimed_id = $headers[$name];
                    } elseif ('/' === $headers[$name][0]) {
                        $parsed_url = parse_url($this->claimed_id);
                        $this->identity = $this->claimed_id = $parsed_url['scheme'] . '://' . $parsed_url['host'] . $headers[$name];
                    }
                }
            }
        }

        return $headers;
    }

    protected function request_streams($url, $method, $params, $update_claimed_id)
    {
        if (!$this->hostExists($url)) {
            throw new \ErrorException("Could not connect to $url.", 404);
        }

        if (empty($this->cnmatch)) {
            $this->cnmatch = parse_url($url, PHP_URL_HOST);
        }

        $params = http_build_query($params, '', '&');
        switch ($method) {
            case 'GET':
                $opts = [
                    'http' => [
                        'method' => 'GET',
                        'header' => 'Accept: application/xrds+xml, */*',
                        'user_agent' => $this->user_agent,
                        'ignore_errors' => true,
                    ],
                    'ssl' => [
                        'CN_match' => $this->cnmatch,
                    ],
                ];
                $url = $url . ($params ? '?' . $params : '');
                if (!empty($this->proxy)) {
                    $opts['http']['proxy'] = $this->proxy_url();
                }
                break;
            case 'POST':
                $opts = [
                    'http' => [
                        'method' => 'POST',
                        'header' => 'Content-type: application/x-www-form-urlencoded',
                        'user_agent' => $this->user_agent,
                        'content' => $params,
                        'ignore_errors' => true,
                    ],
                    'ssl' => [
                        'CN_match' => $this->cnmatch,
                    ],
                ];
                if (!empty($this->proxy)) {
                    $opts['http']['proxy'] = $this->proxy_url();
                }
                break;
            case 'HEAD':
                // We want to send a HEAD request, but since get_headers() doesn't
                // accept $context parameter, we have to change the defaults.
                $default = stream_context_get_options(stream_context_get_default());

                // PHP does not reset all options. Instead, it just sets the options
                // available in the passed array, therefore set the defaults manually.
                $default += [
                    'http' => [],
                    'ssl' => [],
                ];
                $default['http'] += [
                    'method' => 'GET',
                    'header' => '',
                    'user_agent' => '',
                    'ignore_errors' => false,
                ];
                $default['ssl'] += [
                    'CN_match' => '',
                ];

                $opts = [
                    'http' => [
                        'method' => 'HEAD',
                        'header' => 'Accept: application/xrds+xml, */*',
                        'user_agent' => $this->user_agent,
                        'ignore_errors' => true,
                    ],
                    'ssl' => [
                        'CN_match' => $this->cnmatch,
                    ],
                ];

                // Enable validation of the SSL certificates.
                if ($this->verify_peer) {
                    $default['ssl'] += [
                        'verify_peer' => false,
                        'capath' => '',
                        'cafile' => '',
                    ];
                    $opts['ssl'] += [
                        'verify_peer' => true,
                        'capath' => $this->capath,
                        'cafile' => $this->cainfo,
                    ];
                }

                // Change the stream context options.
                stream_context_get_default($opts);

                $headers = get_headers($url . ($params ? '?' . $params : ''));

                // Restore the stream context options.
                stream_context_get_default($default);

                if (!empty($headers)) {
                    if (405 == (int) mb_substr($headers[0], mb_strlen('HTTP/1.1 '))) {
                        // The server doesn't support HEAD - emulate it with a GET.
                        $args = func_get_args();
                        $args[1] = 'GET';
                        call_user_func_array([$this, 'request_streams'], $args);
                        $headers = $this->headers;
                    } else {
                        $headers = $this->parse_header_array($headers, $update_claimed_id);
                    }
                } else {
                    $headers = [];
                }

                return $headers;
        }

        if ($this->verify_peer) {
            $opts['ssl'] += [
                'verify_peer' => true,
                'capath' => $this->capath,
                'cafile' => $this->cainfo,
            ];
        }

        $context = stream_context_create($opts);
        # PHP 8.5 起棄用 $http_response_header：PHP 8.4+ 用 http_get_last_response_headers()，舊版改由 stream_get_meta_data() 取得
        if (function_exists('http_get_last_response_headers')) {
            $data = file_get_contents($url, false, $context);
            $response_headers = http_get_last_response_headers();
        } else {
            $data = false;
            $response_headers = null;
            $fp = fopen($url, 'rb', false, $context);
            if (false !== $fp) {
                $meta = stream_get_meta_data($fp);
                $response_headers = isset($meta['wrapper_data']) ? $meta['wrapper_data'] : null;
                $data = stream_get_contents($fp);
                fclose($fp);
            }
        }
        # This is a hack for providers who don't support HEAD requests.
        # It just creates the headers array for the last request in $this->headers.
        if (is_array($response_headers)) {
            $this->headers = $this->parse_header_array($response_headers, $update_claimed_id);
        }

        return $data;
    }

    protected function request($url, $method = 'GET', $params = [], $update_claimed_id = false)
    {
        $use_curl = false;

        if (function_exists('curl_init')) {
            if (!$use_curl) {
                # When allow_url_fopen is disabled, PHP streams will not work.
                $use_curl = !ini_get('allow_url_fopen');
            }

            if (!$use_curl) {
                # When there is no HTTPS wrapper, PHP streams cannott be used.
                $use_curl = !in_array('https', stream_get_wrappers());
            }

            if (!$use_curl) {
                # With open_basedir or safe_mode set, cURL can't follow redirects.
                $use_curl = !(ini_get('safe_mode') || ini_get('open_basedir'));
            }
        }

        return $use_curl ? $this->request_curl($url, $method, $params, $update_claimed_id) : $this->request_streams($url, $method, $params, $update_claimed_id);
    }

    protected function proxy_url()
    {
        $result = '';

        if (!empty($this->proxy)) {
            $result = $this->proxy['host'];

            if (!empty($this->proxy['port'])) {
                $result = $result . ':' . $this->proxy['port'];
            }

            if (!empty($this->proxy['user'])) {
                $result = $this->proxy['user'] . ':' . $this->proxy['pass'] . '@' . $result;
            }

            $result = 'http://' . $result;
        }

        return $result;
    }

    protected function build_url($url, $parts)
    {
        if (isset($url['query'], $parts['query'])) {
            $parts['query'] = $url['query'] . '&' . $parts['query'];
        }

        $url = $parts + $url;
        $url = $url['scheme']
            . '://'
            . (empty($url['username']) ? '' : (empty($url['password']) ? "{$url['username']}@" : "{$url['username']}:{$url['password']}@"))
            . $url['host']
            . (empty($url['port']) ? '' : ":{$url['port']}")
            . (empty($url['path']) ? '' : $url['path'])
            . (empty($url['query']) ? '' : "?{$url['query']}")
            . (empty($url['fragment']) ? '' : "#{$url['fragment']}");

        return $url;
    }

    /**
     * Helper function used to scan for <meta>/<link> tags and extract information
     * from them
     * @param mixed $content
     * @param mixed $tag
     * @param mixed $attrName
     * @param mixed $attrValue
     * @param mixed $valueName
     */
    protected function htmlTag($content, $tag, $attrName, $attrValue, $valueName)
    {
        preg_match_all("#<{$tag}[^>]*$attrName=['\"].*?$attrValue.*?['\"][^>]*$valueName=['\"](.+?)['\"][^>]*/?>#i", $content, $matches1);
        preg_match_all("#<{$tag}[^>]*$valueName=['\"](.+?)['\"][^>]*$attrName=['\"].*?$attrValue.*?['\"][^>]*/?>#i", $content, $matches2);

        $result = array_merge($matches1[1], $matches2[1]);

        return empty($result) ? false : $result[0];
    }

    /**
     * Performs Yadis and HTML discovery. Normally not used.
     * @param $url Identity URL.
     * @throws ErrorException
     * @return string OP Endpoint (i.e. OpenID provider address).
     */
    public function discover($url)
    {
        if (!$url) {
            throw new \ErrorException('No identity supplied.');
        }

        # Use xri.net proxy to resolve i-name identities
        if (!preg_match('#^https?:#', $url)) {
            $url = "https://xri.net/$url";
        }

        # We save the original url in case of Yadis discovery failure.
        # It can happen when we'll be lead to an XRDS document
        # which does not have any OpenID2 services.
        $originalUrl = $url;

        # A flag to disable yadis discovery in case of failure in headers.
        $yadis = true;

        # Allows optional regex replacement of the URL, e.g. to use Google Apps
        # as an OpenID provider without setting up XRDS on the domain hosting.
        if (null !== $this->xrds_override_pattern && null !== $this->xrds_override_replacement) {
            $url = preg_replace($this->xrds_override_pattern, $this->xrds_override_replacement, $url);
        }

        # We'll jump a maximum of 5 times, to avoid endless redirections.
        for ($i = 0; $i < 5; $i++) {
            if ($yadis) {
                $headers = $this->request($url, 'HEAD', [], true);

                $next = false;
                if (isset($headers['x-xrds-location'])) {
                    $url = $this->build_url(parse_url($url), parse_url(trim($headers['x-xrds-location'])));
                    $next = true;
                }

                if (isset($headers['content-type']) && $this->is_allowed_type($headers['content-type'])) {
                    # Found an XRDS document, now let's find the server, and optionally delegate.
                    $content = $this->request($url, 'GET');

                    preg_match_all('#<Service.*?>(.*?)</Service>#s', $content, $m);
                    foreach ($m[1] as $content) {
                        $content = ' ' . $content; # The space is added, so that strpos doesn't return 0.

                        # OpenID 2
                        $ns = preg_quote('http://specs.openid.net/auth/2.0/', '#');
                        if (preg_match('#<Type>\s*' . $ns . '(server|signon)\s*</Type>#s', $content, $type)) {
                            if ('server' === $type[1]) {
                                $this->identifier_select = true;
                            }

                            preg_match('#<URI.*?>(.*)</URI>#', $content, $server);
                            preg_match('#<(Local|Canonical)ID>(.*)</\1ID>#', $content, $delegate);
                            if (empty($server)) {
                                return false;
                            }
                            # Does the server advertise support for either AX or SREG?
                            $this->ax = (bool) mb_strpos($content, '<Type>http://openid.net/srv/ax/1.0</Type>');
                            $this->sreg = mb_strpos($content, '<Type>http://openid.net/sreg/1.0</Type>')
                            || mb_strpos($content, '<Type>http://openid.net/extensions/sreg/1.1</Type>');

                            $server = $server[1];
                            if (isset($delegate[2])) {
                                $this->identity = trim($delegate[2]);
                            }

                            $this->version = 2;

                            $this->server = $server;

                            return $server;
                        }

                        # OpenID 1.1
                        $ns = preg_quote('http://openid.net/signon/1.1', '#');
                        if (preg_match('#<Type>\s*' . $ns . '\s*</Type>#s', $content)) {
                            preg_match('#<URI.*?>(.*)</URI>#', $content, $server);
                            preg_match('#<.*?Delegate>(.*)</.*?Delegate>#', $content, $delegate);
                            if (empty($server)) {
                                return false;
                            }
                            # AX can be used only with OpenID 2.0, so checking only SREG
                            $this->sreg = mb_strpos($content, '<Type>http://openid.net/sreg/1.0</Type>')
                            || mb_strpos($content, '<Type>http://openid.net/extensions/sreg/1.1</Type>');

                            $server = $server[1];
                            if (isset($delegate[1])) {
                                $this->identity = $delegate[1];
                            }

                            $this->version = 1;

                            $this->server = $server;

                            return $server;
                        }
                    }

                    $next = true;
                    $yadis = false;
                    $url = $originalUrl;
                    $content = null;
                    break;
                }
                if ($next) {
                    continue;
                }

                # There are no relevant information in headers, so we search the body.
                $content = $this->request($url, 'GET', [], true);

                if (isset($this->headers['x-xrds-location'])) {
                    $url = $this->build_url(parse_url($url), parse_url(trim($this->headers['x-xrds-location'])));
                    continue;
                }

                $location = $this->htmlTag($content, 'meta', 'http-equiv', 'X-XRDS-Location', 'content');
                if ($location) {
                    $url = $this->build_url(parse_url($url), parse_url($location));
                    continue;
                }
            }

            if (!$content) {
                $content = $this->request($url, 'GET');
            }

            # At this point, the YADIS Discovery has failed, so we'll switch
            # to openid2 HTML discovery, then fallback to openid 1.1 discovery.
            $server = $this->htmlTag($content, 'link', 'rel', 'openid2.provider', 'href');
            $delegate = $this->htmlTag($content, 'link', 'rel', 'openid2.local_id', 'href');
            $this->version = 2;

            if (!$server) {
                # The same with openid 1.1
                $server = $this->htmlTag($content, 'link', 'rel', 'openid.server', 'href');
                $delegate = $this->htmlTag($content, 'link', 'rel', 'openid.delegate', 'href');
                $this->version = 1;
            }

            if ($server) {
                # We found an OpenID2 OP Endpoint
                if ($delegate) {
                    # We have also found an OP-Local ID.
                    $this->identity = $delegate;
                }
                $this->server = $server;

                return $server;
            }

            throw new \ErrorException("No OpenID Server found at $url", 404);
        }
        throw new \ErrorException('Endless redirection!', 500);
    }

    protected function is_allowed_type($content_type)
    {
        # Apparently, some providers return XRDS documents as text/html.
        # While it is against the spec, allowing this here shouldn't break
        # compatibility with anything.
        $allowed_types = ['application/xrds+xml', 'text/html', 'text/xml'];

        foreach ($allowed_types as $type) {
            if (false !== mb_strpos($content_type, $type)) {
                return true;
            }
        }

        return false;
    }

    protected function sregParams()
    {
        $params = [];
        # We always use SREG 1.1, even if the server is advertising only support for 1.0.
        # That's because it's fully backwards compatibile with 1.0, and some providers
        # advertise 1.0 even if they accept only 1.1. One such provider is myopenid.com
        $params['openid.ns.sreg'] = 'http://openid.net/extensions/sreg/1.1';
        if ($this->required) {
            $params['openid.sreg.required'] = [];
            foreach ($this->required as $required) {
                if (!isset(self::$ax_to_sreg[$required])) {
                    continue;
                }

                $params['openid.sreg.required'][] = self::$ax_to_sreg[$required];
            }
            $params['openid.sreg.required'] = implode(',', $params['openid.sreg.required']);
        }

        if ($this->optional) {
            $params['openid.sreg.optional'] = [];
            foreach ($this->optional as $optional) {
                if (!isset(self::$ax_to_sreg[$optional])) {
                    continue;
                }

                $params['openid.sreg.optional'][] = self::$ax_to_sreg[$optional];
            }
            $params['openid.sreg.optional'] = implode(',', $params['openid.sreg.optional']);
        }

        return $params;
    }

    protected function axParams()
    {
        $params = [];
        if ($this->required || $this->optional) {
            $params['openid.ns.ax'] = 'http://openid.net/srv/ax/1.0';
            $params['openid.ax.mode'] = 'fetch_request';
            $this->aliases = [];
            $counts = [];
            $required = [];
            $optional = [];
            foreach (['required', 'optional'] as $type) {
                foreach ($this->$type as $alias => $field) {
                    if (is_int($alias)) {
                        $alias = strtr($field, '/', '_');
                    }

                    $this->aliases[$alias] = 'http://axschema.org/' . $field;
                    if (empty($counts[$alias])) {
                        $counts[$alias] = 0;
                    }

                    $counts[$alias] += 1;
                    ${$type}[] = $alias;
                }
            }
            foreach ($this->aliases as $alias => $ns) {
                $params['openid.ax.type.' . $alias] = $ns;
            }
            foreach ($counts as $alias => $count) {
                if (1 == $count) {
                    continue;
                }

                $params['openid.ax.count.' . $alias] = $count;
            }

            # Don't send empty ax.requied and ax.if_available.
            # Google and possibly other providers refuse to support ax when one of these is empty.
            if ($required) {
                $params['openid.ax.required'] = implode(',', $required);
            }
            if ($optional) {
                $params['openid.ax.if_available'] = implode(',', $optional);
            }
        }

        return $params;
    }

    protected function authUrl_v1($immediate)
    {
        $returnUrl = $this->returnUrl;
        # If we have an openid.delegate that is different from our claimed id,
        # we need to somehow preserve the claimed id between requests.
        # The simplest way is to just send it along with the return_to url.
        if ($this->identity != $this->claimed_id) {
            $returnUrl .= (mb_strpos($returnUrl, '?') ? '&' : '?') . 'openid.claimed_id=' . $this->claimed_id;
        }

        $params = [
            'openid.return_to' => $returnUrl,
            'openid.mode' => $immediate ? 'checkid_immediate' : 'checkid_setup',
            'openid.identity' => $this->identity,
            'openid.trust_root' => $this->trustRoot,
        ] + $this->sregParams();

        return $this->build_url(parse_url($this->server), ['query' => http_build_query($params, '', '&')]);
    }

    protected function authUrl_v2($immediate)
    {
        $params = [
            'openid.ns' => 'http://specs.openid.net/auth/2.0',
            'openid.mode' => $immediate ? 'checkid_immediate' : 'checkid_setup',
            'openid.return_to' => $this->returnUrl,
            'openid.realm' => $this->trustRoot,
        ];

        if ($this->ax) {
            $params += $this->axParams();
        }

        if ($this->sreg) {
            $params += $this->sregParams();
        }

        if (!$this->ax && !$this->sreg) {
            # If OP doesn't advertise either SREG, nor AX, let's send them both
            # in worst case we don't get anything in return.
            $params += $this->axParams() + $this->sregParams();
        }

        if (!empty($this->oauth) && is_array($this->oauth)) {
            $params['openid.ns.oauth'] = 'http://specs.openid.net/extensions/oauth/1.0';
            $params['openid.oauth.consumer'] = str_replace(['http://', 'https://'], '', $this->trustRoot);
            $params['openid.oauth.scope'] = implode(' ', $this->oauth);
        }

        if ($this->identifier_select) {
            $params['openid.identity'] = $params['openid.claimed_id'] = 'http://specs.openid.net/auth/2.0/identifier_select';
        } else {
            $params['openid.identity'] = $this->identity;
            $params['openid.claimed_id'] = $this->claimed_id;
        }

        return $this->build_url(parse_url($this->server), ['query' => http_build_query($params, '', '&')]);
    }

    /**
     * Returns authentication url. Usually, you want to redirect your user to it.
     * @param mixed $immediate
     * @throws ErrorException
     * @return string The authentication url.
     */
    public function authUrl($immediate = false)
    {
        if ($this->setup_url && !$immediate) {
            return $this->setup_url;
        }

        if (!$this->server) {
            $this->discover($this->identity);
        }

        if (2 == $this->version) {
            return $this->authUrl_v2($immediate);
        }

        return $this->authUrl_v1($immediate);
    }

    /**
     * Performs OpenID verification with the OP.
     * @throws ErrorException
     * @return bool Whether the verification was successful.
     */
    public function validate()
    {
        # If the request was using immediate mode, a failure may be reported
        # by presenting user_setup_url (for 1.1) or reporting
        # mode 'setup_needed' (for 2.0). Also catching all modes other than
        # id_res, in order to avoid throwing errors.
        if (isset($this->data['openid_user_setup_url'])) {
            $this->setup_url = $this->data['openid_user_setup_url'];

            return false;
        }
        if ('id_res' !== $this->mode) {
            return false;
        }

        $this->claimed_id = isset($this->data['openid_claimed_id']) ? $this->data['openid_claimed_id'] : $this->data['openid_identity'];
        $params = [
            'openid.assoc_handle' => $this->data['openid_assoc_handle'],
            'openid.signed' => $this->data['openid_signed'],
            'openid.sig' => $this->data['openid_sig'],
        ];

        if (isset($this->data['openid_ns'])) {
            # We're dealing with an OpenID 2.0 server, so let's set an ns
            # Even though we should know location of the endpoint,
            # we still need to verify it by discovery, so $server is not set here
            $params['openid.ns'] = 'http://specs.openid.net/auth/2.0';
        } elseif (isset($this->data['openid_claimed_id'])
            && $this->data['openid_claimed_id'] != $this->data['openid_identity']) {
            # If it's an OpenID 1 provider, and we've got claimed_id,
            # we have to append it to the returnUrl, like authUrl_v1 does.
            $this->returnUrl .= (mb_strpos($this->returnUrl, '?') ? '&' : '?') . 'openid.claimed_id=' . $this->claimed_id;
        }

        if ($this->data['openid_return_to'] != $this->returnUrl) {
            # The return_to url must match the url of current request.
            # I'm assuing that noone will set the returnUrl to something that doesn't make sense.
            return false;
        }

        $server = $this->discover($this->claimed_id);
        // discovery 取得的 OP 端點必須是指定主機，避免攻擊者以假 OP 回應 is_valid
        if (!$this->isAllowedServer($server)) {
            return false;
        }

        foreach (explode(',', $this->data['openid_signed']) as $item) {
            # Checking whether magic_quotes_gpc is turned on, because
            # the function may fail if it is. For example, when fetching
            # AX namePerson, it might containg an apostrophe, which will be escaped.
            # In such case, validation would fail, since we'd send different data than OP
            # wants to verify. stripslashes() should solve that problem, but we can't
            # use it when magic_quotes is off.
            $value = $this->data['openid_' . str_replace('.', '_', $item)];
            $params['openid.' . $item] = function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc() ? stripslashes($value) : $value;
        }

        $params['openid.mode'] = 'check_authentication';

        $response = $this->request($server, 'POST', $params);

        return is_string($response) && 1 === preg_match('/^is_valid[ \t]*:[ \t]*true[ \t]*\r?$/m', $response);
    }

    /**
     * 檢查 OP 端點是否為允許的主機（未設定 allowed_server_host 時一律拒絕）
     */
    protected function isAllowedServer($server)
    {
        if (!is_string($this->allowed_server_host) || '' === $this->allowed_server_host || !is_string($server) || '' === $server) {
            return false;
        }
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $server)) {
            return false;
        }
        $parts = parse_url($server);
        if (false === $parts || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        return strtolower($parts['host']) === strtolower($this->allowed_server_host);
    }

    protected function getAxAttributes()
    {
        $result = [];

        if ($alias = $this->getNamespaceAlias('http://openid.net/srv/ax/1.0', 'ax')) {
            $prefix = 'openid_' . $alias;
            $length = mb_strlen('http://axschema.org/');

            foreach (explode(',', $this->data['openid_signed']) as $key) {
                $keyMatch = $alias . '.type.';

                if (0 !== strncmp($key, $keyMatch, mb_strlen($keyMatch))) {
                    continue;
                }

                $key = mb_substr($key, mb_strlen($keyMatch));
                $idv = $prefix . '_value_' . $key;
                $idc = $prefix . '_count_' . $key;
                $key = mb_substr($this->getItem($prefix . '_type_' . $key), $length);

                if (!empty($key)) {
                    if (($count = (int) $this->getItem($idc)) > 0) {
                        $value = [];

                        for ($i = 1; $i <= $count; $i++) {
                            $value[] = $this->getItem($idv . '_' . $i);
                        }

                        $value = (1 == $count) ? reset($value) : $value;
                    } else {
                        $value = $this->getItem($idv);
                    }

                    if (null !== $value) {
                        $result[$key] = $value;
                    }
                }
            }
        }
        // No alias for the AX schema has been found,
        // so there is no AX data in the OP's response.

        return $result;
    }

    protected function getSregAttributes()
    {
        $attributes = [];
        $sreg_to_ax = array_flip(self::$ax_to_sreg);
        foreach (explode(',', $this->data['openid_signed']) as $key) {
            $keyMatch = 'sreg.';
            if (0 !== strncmp($key, $keyMatch, mb_strlen($keyMatch))) {
                continue;
            }
            $key = mb_substr($key, mb_strlen($keyMatch));
            if (!isset($sreg_to_ax[$key])) {
                # The field name isn't part of the SREG spec, so we ignore it.
                continue;
            }
            $attributes[$sreg_to_ax[$key]] = $this->data['openid_sreg_' . $key];
        }

        return $attributes;
    }

    /**
     * Gets AX/SREG attributes provided by OP. should be used only after successful validaton.
     * Note that it does not guarantee that any of the required/optional parameters will be present,
     * or that there will be no other attributes besides those specified.
     * In other words. OP may provide whatever information it wants to.
     *     * SREG names will be mapped to AX names.
     *     * @return Array Array of attributes with keys being the AX schema names, e.g. 'contact/email'
     * @see http://www.axschema.org/types/
     */
    public function getAttributes()
    {
        if (isset($this->data['openid_ns'])
            && 'http://specs.openid.net/auth/2.0' === $this->data['openid_ns']) {
            # OpenID 2.0
            # We search for both AX and SREG attributes, with AX taking precedence.
            return $this->getAxAttributes() + $this->getSregAttributes();
        }

        return $this->getSregAttributes();
    }

    /**
     * Gets an OAuth request token if the OpenID+OAuth hybrid protocol has been used.
     *
     * In order to use the OpenID+OAuth hybrid protocol, you need to add at least one
     * scope to the $openid->oauth array before you get the call to getAuthUrl(), e.g.:
     * $openid->oauth[] = 'https://www.googleapis.com/auth/plus.me';
     *
     * Furthermore the registered consumer name must fit the OpenID realm.
     * To register an OpenID consumer at Google use: https://www.google.com/accounts/ManageDomains
     *
     * @return string|bool OAuth request token on success, FALSE if no token was provided.
     */
    public function getOAuthRequestToken()
    {
        $alias = $this->getNamespaceAlias('http://specs.openid.net/extensions/oauth/1.0');

        return !empty($alias) ? $this->data['openid_' . $alias . '_request_token'] : false;
    }

    /**
     * Gets the alias for the specified namespace, if it's present.
     *
     * @param string $namespace The namespace for which an alias is needed.
     * @param string $hint      Common alias of this namespace, used for optimization.
     * @return string|null The namespace alias if found, otherwise - NULL.
     */
    private function getNamespaceAlias($namespace, $hint = null)
    {
        $result = null;

        if (empty($hint) || $this->getItem('openid_ns_' . $hint) != $namespace) {
            // The common alias is either undefined or points to
            // some other extension - search for another alias..
            $prefix = 'openid_ns_';
            $length = mb_strlen($prefix);

            foreach ($this->data as $key => $val) {
                if (0 === strncmp($key, $prefix, $length) && $val === $namespace) {
                    $result = trim(mb_substr($key, $length));
                    break;
                }
            }
        } else {
            $result = $hint;
        }

        return $result;
    }

    /**
     * Gets an item from the $data array by the specified id.
     *
     * @param string $id The id of the desired item.
     * @return string|null The item if found, otherwise - NULL.
     */
    private function getItem($id)
    {
        return isset($this->data[$id]) ? $this->data[$id] : null;
    }
}
