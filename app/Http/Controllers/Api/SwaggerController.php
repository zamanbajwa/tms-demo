<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SwaggerController extends Controller
{
    /**
     * Get OpenAPI specification.
     */
    public function specification(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'Translation Management Service API',
                'description' => 'A comprehensive API for managing translations with multi-locale support, tagging, and caching.',
                'version' => '1.0.0',
                'contact' => [
                    'name' => 'API Support',
                    'email' => 'support@example.com'
                ]
            ],
            'servers' => [
                [
                    'url' => config('app.url') . '/api',
                    'description' => 'Production server'
                ],
                [
                    'url' => 'http://localhost:8000/api',
                    'description' => 'Development server'
                ]
            ],
            'paths' => $this->getPaths(),
            'components' => $this->getComponents(),
            'security' => [
                [
                    'bearerAuth' => []
                ]
            ]
        ]);
    }

    /**
     * Get API paths specification.
     */
    private function getPaths(): array
    {
        return [
            '/auth/login' => [
                'post' => [
                    'tags' => ['Authentication'],
                    'summary' => 'Login and get API token',
                    'description' => 'Authenticate user and return API token for subsequent requests',
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    '$ref' => '#/components/schemas/LoginRequest'
                                ]
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Login successful',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/LoginResponse'
                                    ]
                                ]
                            ]
                        ],
                        '422' => [
                            'description' => 'Validation error',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ValidationError'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/auth/logout' => [
                'post' => [
                    'tags' => ['Authentication'],
                    'summary' => 'Logout and revoke token',
                    'description' => 'Revoke the current API token',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Logout successful',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/LogoutResponse'
                                    ]
                                ]
                            ]
                        ],
                        '401' => [
                            'description' => 'Unauthorized',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/auth/me' => [
                'get' => [
                    'tags' => ['Authentication'],
                    'summary' => 'Get current user',
                    'description' => 'Get information about the authenticated user',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'User information retrieved',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/UserResponse'
                                    ]
                                ]
                            ]
                        ],
                        '401' => [
                            'description' => 'Unauthorized',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations/{locale}' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Get translations for locale',
                    'description' => 'Get all translations for a specific locale (public endpoint)',
                    'parameters' => [
                        [
                            'name' => 'locale',
                            'in' => 'path',
                            'required' => true,
                            'description' => 'Locale code (e.g., en, fr, es)',
                            'schema' => [
                                'type' => 'string',
                                'example' => 'en'
                            ]
                        ],
                        [
                            'name' => 'group',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Filter by translation group',
                            'schema' => [
                                'type' => 'string',
                                'example' => 'buttons'
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Translations retrieved successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/TranslationsResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations/export' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Export translations',
                    'description' => 'Export translations for frontend applications (public endpoint)',
                    'parameters' => [
                        [
                            'name' => 'locale',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Export specific locale (e.g., en, fr, es). If not provided, exports all locales.',
                            'schema' => [
                                'type' => 'string',
                                'example' => 'en'
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Translations exported successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ExportResponse'
                                    ]
                                ]
                            ]
                        ],
                        '404' => [
                            'description' => 'Locale not found or inactive',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Search translations',
                    'description' => 'Search translations with various filters',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'parameters' => [
                        [
                            'name' => 'key',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Search by translation key',
                            'schema' => [
                                'type' => 'string'
                            ]
                        ],
                        [
                            'name' => 'group',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Filter by group',
                            'schema' => [
                                'type' => 'string'
                            ]
                        ],
                        [
                            'name' => 'tags',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Filter by tags (array)',
                            'schema' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'string'
                                ]
                            ]
                        ],
                        [
                            'name' => 'content',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Search in translation content',
                            'schema' => [
                                'type' => 'string'
                            ]
                        ],
                        [
                            'name' => 'locale',
                            'in' => 'query',
                            'required' => false,
                            'description' => 'Filter by locale',
                            'schema' => [
                                'type' => 'string'
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Search results',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/SearchResponse'
                                    ]
                                ]
                            ]
                        ],
                        '401' => [
                            'description' => 'Unauthorized',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ],
                'post' => [
                    'tags' => ['Translations'],
                    'summary' => 'Create translation key',
                    'description' => 'Create a new translation key with values',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    '$ref' => '#/components/schemas/CreateTranslationRequest'
                                ]
                            ]
                        ]
                    ],
                    'responses' => [
                        '201' => [
                            'description' => 'Translation key created successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/TranslationKeyResponse'
                                    ]
                                ]
                            ]
                        ],
                        '422' => [
                            'description' => 'Validation error',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ValidationError'
                                    ]
                                ]
                            ]
                        ],
                        '401' => [
                            'description' => 'Unauthorized',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations/{translationKey}' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Get translation key details',
                    'description' => 'Get detailed information about a specific translation key',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'parameters' => [
                        [
                            'name' => 'translationKey',
                            'in' => 'path',
                            'required' => true,
                            'description' => 'Translation key ID',
                            'schema' => [
                                'type' => 'integer'
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Translation key details retrieved',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/TranslationKeyResponse'
                                    ]
                                ]
                            ]
                        ],
                        '404' => [
                            'description' => 'Translation key not found',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ],
                'put' => [
                    'tags' => ['Translations'],
                    'summary' => 'Update translation key',
                    'description' => 'Update an existing translation key',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'parameters' => [
                        [
                            'name' => 'translationKey',
                            'in' => 'path',
                            'required' => true,
                            'description' => 'Translation key ID',
                            'schema' => [
                                'type' => 'integer'
                            ]
                        ]
                    ],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    '$ref' => '#/components/schemas/UpdateTranslationRequest'
                                ]
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Translation key updated successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/TranslationKeyResponse'
                                    ]
                                ]
                            ]
                        ],
                        '404' => [
                            'description' => 'Translation key not found',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ],
                'delete' => [
                    'tags' => ['Translations'],
                    'summary' => 'Delete translation key',
                    'description' => 'Delete a translation key and all its values',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'parameters' => [
                        [
                            'name' => 'translationKey',
                            'in' => 'path',
                            'required' => true,
                            'description' => 'Translation key ID',
                            'schema' => [
                                'type' => 'integer'
                            ]
                        ]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Translation key deleted successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/DeleteResponse'
                                    ]
                                ]
                            ]
                        ],
                        '404' => [
                            'description' => 'Translation key not found',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ErrorResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations/locales' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Get active locales',
                    'description' => 'Get all active locales',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Locales retrieved successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/LocalesResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ],
            '/translations/tags' => [
                'get' => [
                    'tags' => ['Translations'],
                    'summary' => 'Get active tags',
                    'description' => 'Get all active translation tags',
                    'security' => [
                        ['bearerAuth' => []]
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Tags retrieved successfully',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/TagsResponse'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }

    /**
     * Get components specification.
     */
    private function getComponents(): array
    {
        return [
            'securitySchemes' => [
                'bearerAuth' => [
                    'type' => 'http',
                    'scheme' => 'bearer',
                    'bearerFormat' => 'JWT'
                ]
            ],
            'schemas' => [
                'LoginRequest' => [
                    'type' => 'object',
                    'required' => ['email', 'password', 'device_name'],
                    'properties' => [
                        'email' => [
                            'type' => 'string',
                            'format' => 'email',
                            'example' => 'user@example.com'
                        ],
                        'password' => [
                            'type' => 'string',
                            'example' => 'password123'
                        ],
                        'device_name' => [
                            'type' => 'string',
                            'example' => 'My Device'
                        ]
                    ]
                ],
                'LoginResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'user' => [
                            '$ref' => '#/components/schemas/User'
                        ],
                        'token' => [
                            'type' => 'string',
                            'example' => 'generated_token_here'
                        ],
                        'token_type' => [
                            'type' => 'string',
                            'example' => 'Bearer'
                        ],
                        'expires_at' => [
                            'type' => 'string',
                            'format' => 'date-time',
                            'example' => '2024-02-01T00:00:00.000000Z'
                        ]
                    ]
                ],
                'LogoutResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'message' => [
                            'type' => 'string',
                            'example' => 'Successfully logged out'
                        ]
                    ]
                ],
                'UserResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'user' => [
                            '$ref' => '#/components/schemas/User'
                        ]
                    ]
                ],
                'User' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'type' => 'integer',
                            'example' => 1
                        ],
                        'name' => [
                            'type' => 'string',
                            'example' => 'John Doe'
                        ],
                        'email' => [
                            'type' => 'string',
                            'format' => 'email',
                            'example' => 'user@example.com'
                        ],
                        'email_verified_at' => [
                            'type' => 'string',
                            'format' => 'date-time',
                            'nullable' => true
                        ],
                        'created_at' => [
                            'type' => 'string',
                            'format' => 'date-time'
                        ],
                        'updated_at' => [
                            'type' => 'string',
                            'format' => 'date-time'
                        ]
                    ]
                ],
                'TranslationsResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'locale' => [
                            'type' => 'string',
                            'example' => 'en'
                        ],
                        'group' => [
                            'type' => 'string',
                            'nullable' => true,
                            'example' => 'buttons'
                        ],
                        'translations' => [
                            'type' => 'object',
                            'additionalProperties' => [
                                'type' => 'string'
                            ],
                            'example' => [
                                'button.save' => 'Save',
                                'button.cancel' => 'Cancel'
                            ]
                        ],
                        'timestamp' => [
                            'type' => 'string',
                            'format' => 'date-time',
                            'example' => '2024-01-01T12:00:00.000000Z'
                        ]
                    ]
                ],
                'ExportResponse' => [
                    'type' => 'object',
                    'description' => 'Export response can be either a single locale object or multiple locales',
                    'oneOf' => [
                        [
                            'type' => 'object',
                            'description' => 'Single locale export',
                            'additionalProperties' => [
                                'type' => 'string'
                            ],
                            'example' => [
                                'welcome.message' => 'Welcome',
                                'button.save' => 'Save'
                            ]
                        ],
                        [
                            'type' => 'object',
                            'description' => 'Multiple locales export',
                            'additionalProperties' => [
                                'type' => 'object',
                                'additionalProperties' => [
                                    'type' => 'string'
                                ]
                            ],
                            'example' => [
                                'en' => [
                                    'welcome.message' => 'Welcome',
                                    'button.save' => 'Save'
                                ],
                                'fr' => [
                                    'welcome.message' => 'Bienvenue',
                                    'button.save' => 'Enregistrer'
                                ]
                            ]
                        ]
                    ]
                ],
                'SearchResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'data' => [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/TranslationKey'
                            ]
                        ],
                        'pagination' => [
                            'type' => 'object',
                            'properties' => [
                                'current_page' => [
                                    'type' => 'integer',
                                    'example' => 1
                                ],
                                'last_page' => [
                                    'type' => 'integer',
                                    'example' => 5
                                ],
                                'per_page' => [
                                    'type' => 'integer',
                                    'example' => 20
                                ],
                                'total' => [
                                    'type' => 'integer',
                                    'example' => 100
                                ],
                                'from' => [
                                    'type' => 'integer',
                                    'example' => 1
                                ],
                                'to' => [
                                    'type' => 'integer',
                                    'example' => 20
                                ]
                            ]
                        ],
                        'filters' => [
                            'type' => 'object',
                            'description' => 'Applied filters',
                            'additionalProperties' => true
                        ]
                    ]
                ],
                'CreateTranslationRequest' => [
                    'type' => 'object',
                    'required' => ['key', 'translations'],
                    'properties' => [
                        'key' => [
                            'type' => 'string',
                            'example' => 'welcome.title'
                        ],
                        'description' => [
                            'type' => 'string',
                            'example' => 'Welcome page title'
                        ],
                        'group' => [
                            'type' => 'string',
                            'example' => 'general'
                        ],
                        'translations' => [
                            'type' => 'object',
                            'additionalProperties' => [
                                'type' => 'string'
                            ],
                            'example' => [
                                'en' => 'Welcome',
                                'fr' => 'Bienvenue',
                                'es' => 'Bienvenido'
                            ]
                        ],
                        'tags' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'string'
                            ],
                            'example' => ['web', 'public']
                        ],
                        'is_active' => [
                            'type' => 'boolean',
                            'default' => true
                        ]
                    ]
                ],
                'UpdateTranslationRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'description' => [
                            'type' => 'string',
                            'example' => 'Updated description'
                        ],
                        'group' => [
                            'type' => 'string',
                            'example' => 'general'
                        ],
                        'translations' => [
                            'type' => 'object',
                            'additionalProperties' => [
                                'type' => 'string'
                            ],
                            'example' => [
                                'en' => 'Updated Welcome',
                                'fr' => 'Bienvenue Mise à jour'
                            ]
                        ],
                        'tags' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'string'
                            ],
                            'example' => ['web', 'mobile', 'public']
                        ],
                        'is_active' => [
                            'type' => 'boolean'
                        ]
                    ]
                ],
                'TranslationKeyResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'message' => [
                            'type' => 'string',
                            'example' => 'Translation key created successfully'
                        ],
                        'data' => [
                            '$ref' => '#/components/schemas/TranslationKey'
                        ]
                    ]
                ],
                'TranslationKey' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'type' => 'integer',
                            'example' => 1
                        ],
                        'key' => [
                            'type' => 'string',
                            'example' => 'welcome.title'
                        ],
                        'description' => [
                            'type' => 'string',
                            'nullable' => true,
                            'example' => 'Welcome page title'
                        ],
                        'group' => [
                            'type' => 'string',
                            'example' => 'general'
                        ],
                        'is_active' => [
                            'type' => 'boolean',
                            'example' => true
                        ],
                        'created_at' => [
                            'type' => 'string',
                            'format' => 'date-time'
                        ],
                        'updated_at' => [
                            'type' => 'string',
                            'format' => 'date-time'
                        ],
                        'translation_values' => [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/TranslationValue'
                            ]
                        ],
                        'tags' => [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/TranslationTag'
                            ]
                        ]
                    ]
                ],
                'TranslationValue' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'type' => 'integer',
                            'example' => 1
                        ],
                        'value' => [
                            'type' => 'string',
                            'example' => 'Welcome'
                        ],
                        'is_active' => [
                            'type' => 'boolean',
                            'example' => true
                        ],
                        'locale' => [
                            '$ref' => '#/components/schemas/Locale'
                        ]
                    ]
                ],
                'TranslationTag' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'type' => 'integer',
                            'example' => 1
                        ],
                        'name' => [
                            'type' => 'string',
                            'example' => 'web'
                        ],
                        'description' => [
                            'type' => 'string',
                            'nullable' => true,
                            'example' => 'Web application translations'
                        ],
                        'is_active' => [
                            'type' => 'boolean',
                            'example' => true
                        ]
                    ]
                ],
                'Locale' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => [
                            'type' => 'integer',
                            'example' => 1
                        ],
                        'code' => [
                            'type' => 'string',
                            'example' => 'en'
                        ],
                        'name' => [
                            'type' => 'string',
                            'example' => 'English'
                        ],
                        'is_active' => [
                            'type' => 'boolean',
                            'example' => true
                        ],
                        'is_default' => [
                            'type' => 'boolean',
                            'example' => true
                        ]
                    ]
                ],
                'LocalesResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'data' => [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/Locale'
                            ]
                        ]
                    ]
                ],
                'TagsResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'data' => [
                            'type' => 'array',
                            'items' => [
                                '$ref' => '#/components/schemas/TranslationTag'
                            ]
                        ]
                    ]
                ],
                'DeleteResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'message' => [
                            'type' => 'string',
                            'example' => 'Translation key deleted successfully'
                        ]
                    ]
                ],
                'ErrorResponse' => [
                    'type' => 'object',
                    'properties' => [
                        'error' => [
                            'type' => 'string',
                            'example' => 'Unauthorized'
                        ],
                        'message' => [
                            'type' => 'string',
                            'example' => 'API token is required'
                        ]
                    ]
                ],
                'ValidationError' => [
                    'type' => 'object',
                    'properties' => [
                        'message' => [
                            'type' => 'string',
                            'example' => 'The given data was invalid.'
                        ],
                        'errors' => [
                            'type' => 'object',
                            'additionalProperties' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'string'
                                ]
                            ],
                            'example' => [
                                'email' => ['The provided credentials are incorrect.']
                            ]
                        ]
                    ]
                ]
            ]
        ];
    }
} 