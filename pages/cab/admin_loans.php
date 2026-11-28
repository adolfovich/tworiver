<?php
if (!defined('SNT_BOOTSTRAPPED')) { http_response_code(404); exit; }



if ($user_data['is_admin']) {

  $loans_sum = $db->getOne("SELECT SUM(amount) FROM loans");

  include('tpl/cab/admin_loans.tpl');
} else {
  include('tpl/cab/403.tpl');
}
