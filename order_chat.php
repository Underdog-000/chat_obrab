<?php
session_start(); // если хочешь использовать имя/телефон на спасибо

$api = [
    'key' => '8456',
    'secret' => '4e415ea2ed6765f4e8a14f710920035f',
    'flow_url' => 'https://leadrock.com/URL-GXFQ6-S8GZV'
];

function send_the_order($post, $api)
{
    $params = [
        'flow_url'    => $api['flow_url'],
        'user_phone'  => $post['phone'],
        'user_name'   => $post['name'],
        'other'       => $post['other'],
        'ip'          => $_SERVER['REMOTE_ADDR'],
        'ua'          => $_SERVER['HTTP_USER_AGENT'],
        'api_key'     => $api['key'],
        'sub1'        => $post['sub1'],
        'sub2'        => $post['sub2'],
        'sub3'        => $post['sub3'],
        'sub4'        => $post['sub4'],
        'sub5'        => $post['sub5'],
        'ajax'        => 1,
    ];

    $url = 'https://leadrock.com/api/v2/lead/save';

    // получаем track_id
    $trackUrl = $params['flow_url'] . (strpos($params['flow_url'], '?') === false ? '?' : '&') . http_build_query($params);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $trackUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
    $params['track_id'] = curl_exec($ch);

    // подписываем запрос
    $params['sign'] = sha1(http_build_query($params) . $api['secret']);

    // создаём лид
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    $result = json_decode(curl_exec($ch), true);
    curl_close($ch);

    // лог
    $_POST['response']    = isset($result) ? $result : '';
    $_POST['leadcreateAt'] = date('Y-m-d H:i:s', time());
    file_put_contents('lead_logs.txt', print_r($_POST, true), FILE_APPEND);

    // если нужно имя/телефон на странице спасибо
    $_SESSION['client_name']  = $post['name'];
    $_SESSION['client_phone'] = $post['phone'];

    // простой редирект на /confirm/confirm.php
    // если хочешь передавать track_id на спасибо:
    // $thankyou = 'confirm/confirm.php?track_id=' . urlencode($params['track_id']);
    $thankyou = 'confirm.php';

    header('Location: ' . (empty($post['success_page']) ? $thankyou : $post['success_page']));
    exit();
}

if (!empty($_POST['phone'])) {

    
    send_the_order($_REQUEST, $api);
}

// прокидываем GET-параметры в action формы
if (!empty($_GET)) {
?>
    <script type="text/javascript">
        window.onload = function() {
            let forms = document.getElementsByTagName("form");
            for (let i = 0; i < forms.length; i++) {
                let form = forms[i];
                form.setAttribute('action', form.getAttribute('action') + "?<?php echo http_build_query($_GET) ?>");
                form.setAttribute('method', 'post');
            }
        };
    </script>
<?php
}
?>
