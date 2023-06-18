<?php

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\SS_List;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\ArrayList;

class SubDataObject extends DataObject {};

class StandardApiController extends Controller
{
    // these constants have short strings cos being config it can be done in yml
    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_PRIVATE = 'private';
    public const TYPE_READ_ONLY = 'read_only';
    public const TYPE_WRITE_ONLY = 'write_only';
    public const TYPE_READ_WRITE = 'read_write';

    private static $allowed_actions = [
        'myendpoint',
    ];

    // this would be a private static
    private $api_config = [
        'myendpoint' => [
            // private would require a token or to be logged in
            // token would by nature bypass MFA, so it ideally it would need to be not a true login
            // but this could really mess with canView() checks and the like if not actually logged in
            // so probably will need to do a log here.  But won't that spam with silverstripe/auditor style
            // things that record logins?  Maybe it's fine, but it's something to consider. I guess that way
            // you'll at least who'se API access with all the logins. Could do an extension for auditor if appropriate
            // this simply records the access as 'api via token' in a db field somewhere, or just don't record at all
            // write style API's with tokens really seem like they'll need to be logged in
            'visibility' => StandardApiController::VISIBILITY_PUBLIC,
            'type' => StandardApiController::TYPE_READ_ONLY,
            // this top level permission means it will run canView() checks on ALL dataobjects returned
            'permission' => 'canView',
            // could use this so don't need 'MyDataObject.' prefix on things
            // is there a scenario where you wouldn't use a dataobject?
            // could just default to DataObject if not specified if people only what to use controller methods
            'dataClass' => 'MyDataObject',
            // this seems nicer in that it looks like the json response
            // would require looping through it to get the "other_way_around" syntax
            'fields' => [
                'lorem' => 'Lorem',
                'ipsum' => 'Ipsum',
                'email' => [
                    // would need to support AND + OR syntax for permissions? or maybe just a single permission is fine
                    // given there probably isn't a precident for this in the regular group style permission checks..?
                    // would also need to support standard InGroup style permissions - this would be a phase 2 thing
                    'permissions' => 'ADMIN',
                    'field' => 'Email'
                ],
                'subdataobjects' => [
                    'relation' => 'SubDataObjects',
                    // would probably default this to true. seems like a phase 2 thing regardless
                    'eagerLoad' => true,
                    'fields' => [
                        'something' => 'Something',
                        'another_relation' => [
                            // SubDataObject.AnotherRelation
                            // this level of nesting is likely way too much for an API though
                            'relation' => 'AnotherRelation',
                            'fields' => [
                                'else' => 'Else'
                            ]
                        ]
                    ]
                ],
                // by default call a method on this controller
                // could probably make it also allow MyNameSpace\MyClass::myMethod() static calls
                // though this is kind of encourage spaghetti code, so maybe not
                'different-thing-key' => 'different_thing'
            ],
            // this is better in that it makes to the ORM, though it's not as nice to read
            'other_way_around' => [
                'MyDataObject' => [
                    'Lorem' => 'lorem',
                    'Ipsum' => 'ipsum',
                    'SubDataObjects' => [
                        'Something' => 'something'
                    ],
                    'different_thing' => 'different-thing-key'
                ]
            ]
        ]
    ];

    // this would be implemented in the framework app directory
    // this implementation uses config, and is probably what I'll use
    public function myendpoint(HTTPRequest $request): HTTPResponse
    {
        return $this->jsonResponseFromConfig('myendpoint');
    }

    public function different_thing()
    {
        return 'This is the value of different thing';
    }

    // ^ project app (would inherit everything in framework)
    // ==========
    // v framework

    public function jsonResponseFromConfig(string $endpoint)
    {
        $ret = [];
        // using other way around for now, though would use nicer way later and do an initial loop to 'flip' it
        // note I've since redone the normal config, so it should be easier to use without flipping
        foreach ($this->api_config[$endpoint]['other_way_around'] as $do_class => $fields) {
            $dl = DataObject::get($do_class);
            $dl = $this->alterDataListByRequest($dl);
            foreach ($dl as $do) {
                // hardcoding to canView() check for now
                if (!$do->canView()) {
                    continue;
                }
                $r = [];
                foreach ($fields as $field => $label) {
                    // would do permission check on the field here
                    // would 
                    // hardcoded for now, would loop all relations
                    if ($field === 'SubDataObjects') {
                        $relationFieldsToLabels = $label;
                        $dl2 = $do->$field();
                        // should also call $this->alterDataListByRequest($dl2) here, though would need to work out
                        // how to filter the nested things.  probably just f
                        $subdataobjects = [];
                        foreach ($dl2 as $do2) {
                            if (!$do2->canView()) {
                                return;
                            }
                            $subArr = [];
                            foreach ($relationFieldsToLabels as $relationField => $relationLabel) {
                                // would do permission check here ... this should possibly be recursive,
                                // or just have a max depth of 3 like eager loading
                                $subArr[$relationLabel] = $do2->$relationField;
                            }
                            $subdataobjects[] = $subArr;
                        }
                        $r[$label] = $subdataobjects;
                    } else if ($field === 'different_thing') {
                        // hardcoded for now, would do a method_exist() check normally
                        $r[$label] = $this->$field();
                    } else {
                        // I don't think I can do a hasField check here because it may magically use __call()
                        $r[$label] = $do->$field;
                    }
                }
                $ret[] = $r;
            }
        }
        return $this->jsonResponse($ret);
    }

    // this could also live on DataList to change syntax, though it's debatable due to the use of $request
    // syntaix is probably nicer on DataList though
    // for now it's easier to just have everything in one file
    // could in theory also allow ArrayList, though I think I prefer the idea of just using DataList
    private function alterDataListByRequest(DataList $list): DataList
    {
        $request = $this->getRequest();
        // ?filter[email:StartsWith]=bob&filter[firstname]=Bob&filter[subdataobjects.something:EndsWith]=nested
        $filter = $request->getVar('filter');
        // ?sort=email / ?sort=-email / &sortdir=desc / ?sort=email%20desc
        // need to be careful not to allow sql injection here. default sort() method should be fine
        $sort = $request->getVar('sort');
        // either this
        $limit = $request->getVar('limit');
        $offset = $request->getVar('offset');
        // or this (probably this)
        // deafult of, 10 (seems too low)? and default max of 100, though configurable to higher?
        $perPage = $request->getVar('per_page'); // traslates to limit
        $page = $request->getVar('page'); // translates to offset = per_page * page
        if ($filter) {
            $list = $list->filter($filter);
        }
        if ($sort) {
            $list = $list->sort($sort);
        }
        if ($limit) {
            $offset ??= 0;
            $list = $list->limit($limit, $offset);
        }
        return $list;
    }

    // this here is probably a decent amount of value of the StandardApiController - basically do a bunch of stuff you should do
    protected function jsonResponse(iterable $ret)
    {
        $arr = $this->convertToNestedArrays($ret);
        $response = $this->getResponse();
        $response->addHeader('Content-Type', 'application/json');
        $response->setBody(json_encode($arr));
        $response->setStatusCode(200);
        $this->setCacheHeaders();
        return $response;
    }

    // should standard Silverstripe API instead, though this demonstrates the idea
    private function setCacheHeaders()
    {
        $response = $this->getResponse();
        $response->addHeader('Cache-Control', 'max-age=3600, must-revalidate');
        $response->addHeader('Expires', gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
    }
}
