<?php
/**
 * 猫眼电影热映榜处理器
 * 数据来源: https://m.maoyan.com/ajax/movieOnInfoList
 */

class MaoyanHotSearch {

    public function handle($limit = 50) {
        try {
            $url = 'https://m.maoyan.com/ajax/movieOnInfoList';
            $headers = array(
                'User-Agent: Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
                'Accept: application/json, text/plain, */*',
                'Accept-Language: zh-CN,zh;q=0.9',
                'Referer: https://m.maoyan.com/',
                'X-Requested-With: XMLHttpRequest',
            );

            $ch = smartCurlInit();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_ENCODING, 'gzip,deflate');
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $body = smartCurlExec($ch, 'maoyan');
            curl_close($ch);

            if (!$body) return array('success' => false, 'message' => '请求失败（可能被墙或被反爬）');

            // 解析 JSON
            $json = json_decode($body, true);
            if (!$json) {
                return array('success' => false, 'message' => 'JSON 解析失败: ' . json_last_error_msg());
            }

            // 猫眼返回结构: 直接是 movieList 数组
            $movies = array();
            if (isset($json['movieList']) && is_array($json['movieList'])) {
                $movies = $json['movieList'];
            } elseif (isset($json['data']['movieList']) && is_array($json['data']['movieList'])) {
                $movies = $json['data']['movieList'];
            } elseif (is_array($json)) {
                // 兜底：如果本身就是数组
                $movies = $json;
            }

            $result = array();
            foreach ($movies as $m) {
                if (count($result) >= $limit) break;

                $result[] = array(
                    'index' => count($result) + 1,
                    'title' => isset($m['nm']) ? trim($m['nm']) : '',
                    'url'   => isset($m['id']) ? 'https://m.maoyan.com/' . $m['id'] : '',
                    'hot'   => isset($m['wish']) ? $m['wish'] : '',
                );
            }

            if (empty($result)) {
                return array('success' => false, 'message' => '返回数据为空或结构变更');
            }

            return array(
                'success'     => true,
                'title'       => '猫眼电影',
                'subtitle'    => '热映榜',
                'total'       => count($result),
                'update_time' => date('Y-m-d H:i:s'),
                'data'        => $result
            );

        } catch (Exception $e) {
            return array('success' => false, 'message' => '获取失败: ' . $e->getMessage());
        }
    }
}
