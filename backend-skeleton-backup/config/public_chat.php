<?php

declare(strict_types=1);

return [

    /*
    | The public bot stays off until this is explicitly true.
    | The string "false" must not count as on.
    */
    'enabled' => filter_var(env('PUBLIC_CHAT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    | Units reserved per accepted request, and the UTC daily ceiling.
    | Zero cap rejects every request.
    */
    'daily_cost_cap' => (int) env('PUBLIC_CHAT_DAILY_COST_CAP', 0),
    'per_request_cost_ceiling' => (int) env('PUBLIC_CHAT_PER_REQUEST_COST_CEILING', 1),

    'max_output_tokens' => (int) env('PUBLIC_CHAT_MAX_OUTPUT_TOKENS', 256),
    'rate_limit_per_minute_ip' => (int) env('PUBLIC_CHAT_RATE_LIMIT_PER_MINUTE_IP', 20),
    'rate_limit_per_minute_session' => (int) env('PUBLIC_CHAT_RATE_LIMIT_PER_MINUTE_SESSION', 30),
    'max_body_bytes' => (int) env('PUBLIC_CHAT_MAX_BODY_BYTES', 8192),
    'max_message_chars' => (int) env('PUBLIC_CHAT_MAX_MESSAGE_CHARS', 2000),
    'max_product_name_chars' => (int) env('PUBLIC_CHAT_MAX_PRODUCT_NAME_CHARS', 120),

];
