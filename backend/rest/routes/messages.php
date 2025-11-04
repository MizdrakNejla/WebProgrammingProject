<?php

Flight::route("GET /messages", function () {
    $q = Flight::request()->query;
    if (isset($q['receiver_id'])) {
        Flight::json(Flight::message_service()->getInbox($q['receiver_id']));
        return;
    }
    if (isset($q['sender_id'])) {
        Flight::json(Flight::message_service()->getSent($q['sender_id']));
        return;
    }
    Flight::json(Flight::message_service()->getAll());
});

Flight::route("GET /messages/@id", function ($id) {
    Flight::json(Flight::message_service()->getOne($id));
});

Flight::route("POST /message", function () {
    $request = Flight::request()->data->getData();
    $created = Flight::message_service()->create($request);
    Flight::json(['message' => "Message sent", 'data' => $created], 201);
});

Flight::route("PUT /message/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::message_service()->update($id, $request);
    Flight::json(['message' => "Message updated", 'data' => $updated]);
});

Flight::route("PATCH /message/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::message_service()->update($id, $request);
    Flight::json(['message' => "Message partially updated", 'data' => $updated]);
});

Flight::route("DELETE /messages/@id", function ($id) {
    Flight::message_service()->delete($id);
    Flight::json(['message' => "Message deleted successfully"]);
});
