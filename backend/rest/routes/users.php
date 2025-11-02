<?php

Flight::route("GET /users", function () {
    Flight::json(Flight::user_service()->getAll());
});

Flight::route("GET /user_by_id", function () {
    $id = Flight::request()->query['id'] ?? null;
    Flight::json(Flight::user_service()->getOne($id));
});

Flight::route("GET /users/@id", function ($id) {
    Flight::json(Flight::user_service()->getOne($id));
});

Flight::route("POST /user", function () {
    $request = Flight::request()->data->getData();
    $created = Flight::user_service()->create($request);
    Flight::json(['message' => "User created", 'data' => $created], 201);
});

Flight::route("PUT /user/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::user_service()->update($id, $request);
    Flight::json(['message' => "User updated", 'data' => $updated]);
});

Flight::route("PATCH /user/@id", function ($id) {
    $request = Flight::request()->data->getData();
    $updated = Flight::user_service()->patch($id, $request);
    Flight::json(['message' => "User partially updated", 'data' => $updated]);
});

Flight::route("DELETE /users/@id", function ($id) {
    Flight::user_service()->delete($id);
    Flight::json(['message' => "User deleted successfully"]);
});
