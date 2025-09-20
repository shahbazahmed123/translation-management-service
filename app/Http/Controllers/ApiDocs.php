<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="Translation Management Service API",
 *     description="API for managing translations, tags, and exporting localized resources"
 * )
 *
 * @OA\Server(
 *     url="/api",
 *     description="API base path"
 * )
 * @OA\Server(
 *     url="http://127.0.0.1:8000/api",
 *     description="Local dev server"
 * )
 * @OA\Server(
 *     url="http://translation-management-service.test/api",
 *     description="Local vhost"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Paste your token only. The UI will send it as: Bearer {token}"
 * )
 */
class ApiDocs extends Controller
{
    /**
     * @OA\Post(
     *   path="/auth/login",
     *   tags={"auth"},
     *   summary="Login and obtain API token",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"email","password"},
     *       @OA\Property(property="email", type="string", example="admin@example.com"),
     *       @OA\Property(property="password", type="string", example="password"),
     *       @OA\Property(property="device_name", type="string", example="postman")
     *     )
     *   ),
     *   @OA\Response(response=200, description="OK")
     * )
     */
    public function authDocs() {}

    /**
     * @OA\Get(
     *   path="/translations",
     *   tags={"translations"},
     *   summary="List/search translations",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="locale", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="key", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="content", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="tags", in="query", required=false, description="Comma-separated tags", @OA\Schema(type="string")),
     *   @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="OK")
     * )
     *
     * @OA\Post(
     *   path="/translations",
     *   tags={"translations"},
     *   summary="Create translation",
     *   security={{"sanctum":{}}},
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"t_key","locale","content"},
     *       @OA\Property(property="t_key", type="string", example="dashboard.title"),
     *       @OA\Property(property="locale", type="string", example="en"),
     *       @OA\Property(property="content", type="string", example="Dashboard"),
     *       @OA\Property(property="namespace", type="string", example="dashboard"),
     *       @OA\Property(property="group", type="string", example="titles"),
     *       @OA\Property(property="tags", type="array", @OA\Items(type="string", example="web"))
     *     )
     *   ),
     *   @OA\Response(response=201, description="Created")
     * )
     */
    public function translationDocs() {}

    /**
     * @OA\Get(
     *   path="/translations/{id}",
     *   tags={"translations"},
     *   summary="Get a single translation",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=200, description="OK")
     * )
     *
     * @OA\Patch(
     *   path="/translations/{id}",
     *   tags={"translations"},
     *   summary="Update a translation (PATCH does not modify t_key/locale)",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\RequestBody(
     *     required=false,
     *     @OA\JsonContent(
     *       @OA\Property(property="content", type="string", example="Dashboard: Main Title"),
     *       @OA\Property(property="namespace", type="string", example="dashboard"),
     *       @OA\Property(property="group", type="string", example="titles"),
     *       @OA\Property(property="tags", type="array", description="Pass to replace tags; omit to leave unchanged", @OA\Items(type="string", example="web"))
     *     ),
     *     @OA\Examples(example="safe-patch", summary="Update content and tags only", value={
     *        "content": "Dashboard: Main Title",
     *        "tags": {"web","desktop"}
     *     })
     *   ),
     *   @OA\Response(response=200, description="OK"),
     *   @OA\Response(response=422, description="Validation error (e.g., duplicate t_key+locale)")
     * )
     *
     * @OA\Delete(
     *   path="/translations/{id}",
     *   tags={"translations"},
     *   summary="Delete a translation",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *   @OA\Response(response=204, description="No Content")
     * )
     */
    public function translationDetailDocs() {}

    /**
     * @OA\Get(
     *   path="/export/{locale}",
     *   tags={"export"},
     *   summary="Export translations for a locale",
     *   security={{"sanctum":{}}},
     *   @OA\Parameter(name="locale", in="path", required=true, @OA\Schema(type="string")),
     *   @OA\Parameter(name="tags", in="query", required=false, description="Comma-separated tags", @OA\Schema(type="string")),
     *   @OA\Parameter(name="namespace", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Parameter(name="group", in="query", required=false, @OA\Schema(type="string")),
     *   @OA\Response(response=200, description="OK")
     * )
     */
    public function exportDocs() {}
}
