<?php
// The variables the fragments of the guide refer to without declaring them. A fragment that
// declares one of its own simply overwrites it.

use EugeneErg\OpenApi\Builder;
use EugeneErg\OpenApi\Components;
use EugeneErg\OpenApi\Components\Callbacks;
use EugeneErg\OpenApi\Components\Examples;
use EugeneErg\OpenApi\Components\Examples\Example;
use EugeneErg\OpenApi\Components\Headers;
use EugeneErg\OpenApi\Components\Links;
use EugeneErg\OpenApi\Components\Links\Link;
use EugeneErg\OpenApi\Components\Parameters;
use EugeneErg\OpenApi\Components\RequestBodies;
use EugeneErg\OpenApi\Components\Responses;
use EugeneErg\OpenApi\Components\Schemas;
use EugeneErg\OpenApi\Components\Schemas\Abstract\DeferredSchema;
use EugeneErg\OpenApi\Components\Schemas\Abstract\Discriminator;
use EugeneErg\OpenApi\Components\Schemas\Abstract\NodeType;
use EugeneErg\OpenApi\Components\Schemas\Abstract\Xml;
use EugeneErg\OpenApi\Components\Schemas\String\Strings;
use EugeneErg\OpenApi\Components\SecuritySchemes;
use EugeneErg\OpenApi\Components\SecuritySchemes\Oauth2Security;
use EugeneErg\OpenApi\Components\SecuritySchemes\Oauth2Security\Flows\AuthorizationCodeFlow;
use EugeneErg\OpenApi\Components\SecuritySchemes\Oauth2Security\Flows\Scope;
use EugeneErg\OpenApi\Components\SecuritySchemes\Oauth2Security\Flows\Scopes;
use EugeneErg\OpenApi\Exceptions\OpenapiExceptionInterface;
use EugeneErg\OpenApi\Extensions;
use EugeneErg\OpenApi\ExternalDocs;
use EugeneErg\OpenApi\Info;
use EugeneErg\OpenApi\Openapi;
use EugeneErg\OpenApi\PathItems;
use EugeneErg\OpenApi\Paths;
use EugeneErg\OpenApi\Paths\DeferredOperation;
use EugeneErg\OpenApi\Reader;
use EugeneErg\OpenApi\Reference;
use EugeneErg\OpenApi\Securities;
use EugeneErg\OpenApi\Serialization\JsonEncoder;
use EugeneErg\OpenApi\Serialization\YamlDecoder;
use EugeneErg\OpenApi\Serialization\YamlEncoder;
use EugeneErg\OpenApi\Servers;
use EugeneErg\OpenApi\Tags;
use EugeneErg\OpenApi\Version;

$info = new Info(title: 'Example API', version: '1.0.0');
$ok = new Responses\Response(description: 'OK');
$responses = new Responses(x200: $ok);
$notFound = new Responses\Response(description: 'Not found');
$user = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    id: new Schemas\Object\Property(new Schemas\Integer\Schema(), required: true),
));
$dog = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    bark: new Schemas\Object\Property(new Schemas\Boolean\Schema()),
));
$cat = new Schemas\Object\Schema(properties: new Schemas\Object\Properties(
    purr: new Schemas\Object\Property(new Schemas\Boolean\Schema()),
));
$listUsers = new Paths\Operation(responses: $responses, id: 'listUsers');
$openapi = new Openapi(
    info: $info,
    components: new Components(schemas: new Schemas\Untyped\Schemas(User: $user)),
    paths: new Paths(...['/users' => new Paths\Path(get: $listUsers)]),
);
$builder = new Builder(...['openapi.json' => $openapi]);
$output = sys_get_temp_dir() . '/open-api-docs-examples';
