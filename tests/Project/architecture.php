<?php

use Acme\Fixture\Attributes\Source;
use Acme\Fixture\Attributes\Table;
use Acme\Fixture\Enums\CacheKey;
use Acme\Fixture\Enums\SessionKey;
use Acme\Fixture\Helpers\Money;
use Acme\Fixture\Http\Attributes\FromRequest;
use Acme\Fixture\Http\Attributes\Page;
use Acme\Fixture\Routes\Api;
use Acme\Fixture\Routes\Web;
use Acme\Fixture\Traits\DataModel;
use Acme\Fixture\Values\CredentialValue;
use Acme\Fixture\Values\EmailAddressValue;
use Acme\Fixture\Values\RefreshTokenValue;
use Acme\Fixture\Values\RevisionValue;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\Match_;
use Tests\Project\Layer;
use Zerotoprod\Ratify\Architecture;
use Zerotoprod\RatifyPlugins\AdapterOutsideAction\AdapterOutsideAction;
use Zerotoprod\RatifyPlugins\ApiCall\ApiCall;
use Zerotoprod\RatifyPlugins\ArithmeticOnName\ArithmeticOnName;
use Zerotoprod\RatifyPlugins\ColumnString\ColumnString;
use Zerotoprod\RatifyPlugins\ConfigIsInjected\ConfigIsInjected;
use Zerotoprod\RatifyPlugins\DataModels\DataModels;
use Zerotoprod\RatifyPlugins\ForbiddenCode\ForbiddenCode;
use Zerotoprod\RatifyPlugins\ForbiddenType\ForbiddenType;
use Zerotoprod\RatifyPlugins\HeadersAreModels\HeadersAreModels;
use Zerotoprod\RatifyPlugins\ImpureNoun\ImpureNoun;
use Zerotoprod\RatifyPlugins\InlineDecision\InlineDecision;
use Zerotoprod\RatifyPlugins\PestArch\PestArch;
use Zerotoprod\RatifyPlugins\PhpStan\PhpStan;
use Zerotoprod\RatifyPlugins\Rector\Rector;
use Zerotoprod\RatifyPlugins\RequestsAreInjected\RequestsAreInjected;
use Zerotoprod\RatifyPlugins\Responses\Responses;
use Zerotoprod\RatifyPlugins\Routes\Routes;
use Zerotoprod\RatifyPlugins\SensitiveData\SensitiveData;
use Zerotoprod\RatifyPlugins\SourceKey\SourceKey;
use Zerotoprod\RatifyPlugins\Storage\Storage;

/*
 * The project that the fixtures of the rules are written for. It sets up each rule that a test runs over them with FixtureRuleTestCase, and takes
 * nothing from the project that the plugins are in. tests/PhpStan/Foreign/ is another, which shows that the rules work on other names.
 */
return new Architecture(
    root: __DIR__,
    layers: Layer::class,
    namespace: 'Acme\Fixture',
    path: 'app',
    plugins: [
        new PestArch,
        // Only our rules, and what stops them.
        new PhpStan(level: 0, paths: ['app']),
        // What checks the parameters that RequestsAreInjected asks for. No test runs it here.
        new Rector(paths: ['app']),
        new DataModels(DataModel::class, in: [Layer::headers, Layer::requests, Layer::responses]),
        new ArithmeticOnName('revisionArithmetic', names: '/^revision$/i', use: [RevisionValue::class]),
        new ConfigIsInjected(except: [], views: 'resources/views'),
        new RequestsAreInjected(requests: Layer::requests, controllers: Layer::controllers, attribute: FromRequest::class),
        new HeadersAreModels(headers: Layer::headers),
        new ForbiddenCode('dbFacade', message: 'Use Eloquent.', classes: ['Illuminate\Support\Facades\DB', 'DB']),
        new ForbiddenCode('match', message: 'Name the decision.', nodes: [Match_::class]),
        new ForbiddenCode('arrayShape', message: 'Read the value into a DataModel.', comments: '/@var\s+\??(?:array|object)\{/'),
        new ForbiddenCode('todo', message: 'Remove the to-do marker.', comments: '/\bTODO\b|@todo\b/'),
        new InlineDecision,
        new ForbiddenType('modelParameter', types: [Model::class], message: 'Take its DataModel, or the key.', targets: ['parameter'], in: [Layer::app], except: [Layer::casts]),
        new ForbiddenType('modelReturnType', types: [Model::class], message: 'Return its DataModel.', targets: ['return'], in: [Layer::app], except: [Layer::models, Layer::database]),
        new ForbiddenType('stringBucket', names: '/^bucket(name)?$/i', types: ['string'], message: 'Take a value.', in: [Layer::actions, Layer::integrations]),
        new ForbiddenType('stringGeneration', names: '/^generation$/i', types: ['string'], message: 'Take a value.', in: [Layer::actions], targets: ['parameter']),
        new SensitiveData(names: '/(?<!page)(?<!rewrite)(?<!page_)(?<!rewrite_)(?:token|secret|password|jwt|credential|email)$/i', message: 'Take a value.', secrets: [CredentialValue::class, RefreshTokenValue::class], sent: [Layer::props, Layer::responses], alsoRevealedIn: [EmailAddressValue::class => [Layer::database, Layer::controllers]]),
        // Its path rules are LiteralArgument's, and the rules of Responses and Storage about what is given are TypedArgument's.
        new Routes(enums: [Web::class => 'uri', Api::class => 'uri']),
        new AdapterOutsideAction,
        new ApiCall(calls: [Layer::callsRead, Layer::callsWrite], clients: ['Acme\Fixture\Integrations\<System>\<System>Client']),
        // The enums of Sources/Mail are found as well, and left out as they have no table.
        new ColumnString(paths: ['app/Sources/*/*.php'], attribute: Table::class),
        new ImpureNoun(alsoPure: [Money::class]),
        new Responses(in: [Layer::controllers, 'routes/'], models: [Layer::responses, Layer::props], props: [Layer::props], attribute: Page::class),
        new SourceKey(attribute: Source::class),
        new Storage(stores: ['session' => ['keyEnum' => SessionKey::class, 'keysChecked' => 'everywhere', 'valuesFrom' => [Layer::sessionDataModels]], 'cache' => ['keyEnum' => CacheKey::class, 'keysChecked' => 'queries']]),
    ],
);
