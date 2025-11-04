<?php

Flight::route("GET /games", function () {
    Flight::json(Flight::game_service()->getAll());
});

Flight::route("GET /game_by_id", function () {
    $id = Flight::request()->query['id'] ?? null;
    Flight::json(Flight::game_service()->getOne($id));
});

Flight::route("GET /games/@id", function ($id) {
    Flight::json(Flight::game_service()->getOne($id));
});

Flight::route("POST /game", function () {
    $request = Flight::request()->data->getData();
    $created = Flight::game_service()->create($request);
    Flight::json(['message' => "Game created", 'data' => $created], 201);
});

Flight::route("PUT /game/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::game_service()->update($id, $request);
    Flight::json(['message' => "Game updated", 'data' => $updated]);
});

Flight::route("PATCH /game/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::game_service()->update($id, $request);
    Flight::json(['message' => "Game partially updated", 'data' => $updated]);
});

Flight::route("DELETE /games/@id", function ($id) {
    Flight::game_service()->delete($id);
    Flight::json(['message' => "Game deleted successfully"]);
});
