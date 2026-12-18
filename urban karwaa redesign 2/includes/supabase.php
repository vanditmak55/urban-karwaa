<?php
// Urban Karwaa — minimal Supabase REST (PostgREST) client over cURL.
// Every table's RLS policy is fully open to the anon key (see the sister
// project's supabase_open_access.sql), so the anon key is all that's needed
// for every read/write here — no service-role key involved.

require_once __DIR__ . '/config.php';

// Low-level HTTP call, reused by both the REST helpers below and the
// Supabase Auth (GoTrue) calls in driver_auth.php.
function supabase_curl($url, $method = 'GET', $headers = [], $body = null) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('Supabase request failed: ' . $error);
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $decoded = json_decode($response, true);
    return ['status' => $status, 'body' => $decoded];
}

// $query is a raw PostgREST query string, e.g. "select=*&order=name.asc&id=eq.123"
function sb_rest_headers($accessToken = null, $prefer = null) {
    $headers = [
        'apikey: ' . SUPABASE_ANON_KEY,
        'Authorization: Bearer ' . ($accessToken ?: SUPABASE_ANON_KEY),
        'Content-Type: application/json',
    ];
    if ($prefer) $headers[] = 'Prefer: ' . $prefer;
    return $headers;
}

function sb_select($table, $query = '', $accessToken = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $table . ($query ? '?' . $query : '');
    $res = supabase_curl($url, 'GET', sb_rest_headers($accessToken));
    if ($res['status'] >= 400) {
        throw new Exception('Supabase select failed on ' . $table . ': ' . json_encode($res['body']));
    }
    return $res['body'] ?: [];
}

function sb_insert($table, $row, $accessToken = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $table;
    $res = supabase_curl($url, 'POST', sb_rest_headers($accessToken, 'return=representation'), $row);
    if ($res['status'] >= 400) {
        throw new Exception('Supabase insert failed on ' . $table . ': ' . json_encode($res['body']));
    }
    return $res['body'];
}

function sb_upsert($table, $row, $accessToken = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $table;
    $res = supabase_curl($url, 'POST', sb_rest_headers($accessToken, 'resolution=merge-duplicates,return=representation'), $row);
    if ($res['status'] >= 400) {
        throw new Exception('Supabase upsert failed on ' . $table . ': ' . json_encode($res['body']));
    }
    return $res['body'];
}

// $query is the filter part only, e.g. "id=eq.123"
function sb_update($table, $query, $fields, $accessToken = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $table . '?' . $query;
    $res = supabase_curl($url, 'PATCH', sb_rest_headers($accessToken, 'return=representation'), $fields);
    if ($res['status'] >= 400) {
        throw new Exception('Supabase update failed on ' . $table . ': ' . json_encode($res['body']));
    }
    return $res['body'];
}

function sb_uuid4() {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function sb_delete($table, $query, $accessToken = null) {
    $url = SUPABASE_URL . '/rest/v1/' . $table . '?' . $query;
    $res = supabase_curl($url, 'DELETE', sb_rest_headers($accessToken, 'return=representation'));
    if ($res['status'] >= 400) {
        throw new Exception('Supabase delete failed on ' . $table . ': ' . json_encode($res['body']));
    }
    return $res['body'];
}
