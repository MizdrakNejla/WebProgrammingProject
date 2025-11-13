<?php
/**
* @OA\Info(
*     title="API",
*     description="Casino API",
*     version="1.0",
*     @OA\Contact(
*         email="nejla.mizdrak@stu.ibu.edu.ba",
*         name="Nejla Mizdrak"
*     )
* )
*/
/**
* @OA\Server(
*     url= "http://localhost/web/backend",
*     description="API server"
* )
*/
/**
* @OA\SecurityScheme(
*     securityScheme="ApiKey",
*     type="apiKey",
*     in="header",
*     name="Authentication"
* )
*/