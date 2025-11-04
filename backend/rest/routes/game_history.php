<?php

Flight::route("GET /game_history", function () {
    $q = Flight::request()->query;
    if (isset($q['user_id'])) {
        Flight::json(Flight::game_history_service()->getByUser($q['user_id']));
        return;
    }
    if (isset($q['game_id'])) {
        Flight::json(Flight::game_history_service()->getByGame($q['game_id']));
        return;
    }
    Flight::json(Flight::game_history_service()->getAll());
});

Flight::route("GET /game_history/@id", function ($id) {
    Flight::json(Flight::game_history_service()->getOne($id));
});

Flight::route("POST /game_history", function () {
    $request = Flight::request()->data->getData();
    $created = Flight::game_history_service()->create($request);
    Flight::json(['message' => "Game history recorded", 'data' => $created], 201);
});

Flight::route("PUT /game_history/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::game_history_service()->update($id, $request);
    Flight::json(['message' => "Game history updated", 'data' => $updated]);
});

Flight::route("PATCH /game_history/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::game_history_service()->update($id, $request);
    Flight::json(['message' => "Game history partially updated", 'data' => $updated]);
});

Flight::route("DELETE /game_history/@id", function ($id) {
    Flight::game_history_service()->delete($id);
    Flight::json(['message' => "Game history deleted successfully"]);
});
