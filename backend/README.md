# Chatbot tester

Runs test conversations against a chatbot project as any customer, from this machine only.

## Run

    php artisan migrate --seed
    php artisan serve --port=8010

Open http://127.0.0.1:8010.

1. **Connections**: chatbot URL, project slug, order data API URL and the shared secret
   (the host app's `CHATBOT_PROJECT_SECRET`). Use **Test** to check both.
2. **Run**: enter a customer email, load the orders, pick one and press **Chat** on a scenario.
3. Reply in the chat window: text, flow buttons, forms, photos and approvals.

Chats are real. They can create tickets and returns and cancel orders in the connected system.

## Test

    php artisan test
