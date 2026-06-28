<?php
if(!defined('IN_DISCUZ')) {
	exit('Access Denied');
}

class zzza_draw_controller {

	public function handle() {
		if(!zzza_security::check_formhash()) {
			$this->json(array(
				'ok' => false,
				'code' => 'bad_formhash',
				'message' => '页面安全校验失败，请刷新后重试。',
			));
		}

		$result = zzza_draw_service::draw_today();
		$this->json($result);
	}

	private function json($data) {
		@header('Content-Type: application/json; charset=utf-8');
		echo json_encode($data);
		exit;
	}
}
?>
