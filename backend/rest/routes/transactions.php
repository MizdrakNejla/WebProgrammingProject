<?php

Flight::route("GET /transactions", function () {
    Flight::json(Flight::transaction_service()->getAll());
});

Flight::route("GET /transactions/@id", function ($id) {
    Flight::json(Flight::transaction_service()->getOne($id));
});

Flight::route("POST /transaction", function () {
    $request = Flight::request()->data->getData();
    $result = Flight::transaction_service()->create($request);

    if (isset($result['error'])) {
        Flight::json($result, 400);
    } else {
        Flight::json($result, 201);
    }
});

Flight::route("DELETE /transactions/@id", function ($id) {
    Flight::transaction_service()->delete($id);
    Flight::json(['message' => "Transaction deleted successfully"]);
});
