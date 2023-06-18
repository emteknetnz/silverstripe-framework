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
    private static $allowed_actions = [
        'myendpoint',
    ];

    // this would be a private static
    private $api_config = [
        'myendpoint' => [
            'permission' => 'canView',
            // this seems nicer in that it looks like the json resopnse
            // would require looping through it to get the "other_way_around" syntax
            'fields' => [
                'lorem' => 'MyDataObject.Lorem',
                'ipsum' => 'MyDataObject.Ipsum',
                'subdataobjects' => [
                    // this syntax is nice since it gels with eager loading
                    'something' => 'MyDataObject.SubDataObjects.something'
                ],
                'different-thing-key' => 'different_thing'
            ],
            // yeah nah, this is a bad idea. makes it flat though it's hard to read
            'non_starter?' => [
                'MyDataObject.lorem' => 'lorem',
                'MyDataObject.ipsum' => 'ipsum'
            ],
            // this is better in that it makes to the ORM, though it's not as nice to read
            'other_way_around' => [
                'MyDataObject' => [
                    'Lorem' => 'lorem',
                    'Ipsum' => 'ipsum',
                    'SubDataObjects' => [
                        'something' => 'something'
                    ],
                    'different_thing' => 'different-thing-key'
                ]
            ]
        ]
    ];

    public function myendpoint_config(HTTPRequest $request): HTTPResponse
    {
        $ret = [];
        // using other way around for now, though would use nicer way later and do an initial loop to 'flip' it
        foreach ($this->api_config['other_way_around'] as $do_class => $fields) {
            $dl = DataObject::get($do_class);
            $dl = $this->alterDataListByRequest($dl);
            foreach ($dl as $do) {
                // hardcoding to canView() check for now
                if (!$do->canView()) {
                    continue;
                }
                $r = [];
                // <<<<
            }
        }
    }

    public function differet_thing()
    {
        // called via call_user_func()
    }

    // this would be implemented in the project app directory
    public function myendpoint_manual(HTTPRequest $request): HTTPResponse
    {
        $ret = [];
        // ORM - filter by request params
        $dl = DataObject::get()->eagerLoad('SubDataObjects');
        $dl = $this->alterDataListByRequest($dl);
        // ORM - filter by permission based on the current authenticated user
        // in the case of passing in a token, could need to authenticated within this controller?
        // $al = $dl->standardApiCanViewPermissionCheck();
        foreach ($dl as $do) {
            $dl2 = $do->SubDataObjects()::get()->filter(['Title' => 'Some other filter']);
            $subdataobjects = [];
            // this is so trivially easy to do I really do question why you'd want to add
            // a config layer for this, seems like over abstraction
            foreach ($dl2 as $do2) {
                $subdataobjects[] = [
                    'something' => $do2->something
                ];
            }
            $ret[] = [
                // if we were to do field level filtering, it would need to happen at this level
                // that alone could be why we'd want to do this with config instead of manually
                // also just straight up $do->canView() needs to happen here
                'lorem' => $do->lorem,
                'ipsum' => $do->ipsum,
                'subdataobjects' => $subdataobjects
            ];
        }
        return $this->jsonResponse($ret);
    }

    // ^ project app
    // ==========
    // v framework

    // this could also live on DataList to change syntax, though it's debatable due to the use of $request
    // syntaix is probably nicer on DataList though
    // for now it's easier to just have everything in one file
    // could in theory also allow ArrayList, though I think I prefer the idea of just using DataList
    public function alterDataListByRequest(DataList $list): DataList
    {
        $request = $this->getRequest();
        $filter = $request->getVar('filter');
        $sort = $request->getVar('sort');
        $limit = $request->getVar('limit');
        $offset = $request->getVar('offset');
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

    // // hardcoded to canView for now
    // private function filterByPermission(iterable $iterable): Arraylist
    // {
    //     $ret = [];
    //     foreach($iterable as $key => $val) {
    //         if (is_iterable($val)) {
    //             $ret[$key] = $this->convertToNestedArrays($val);
    //         } else {
    //             $ret[$key] = $val;
    //         }
    //     }
    //     return $ret;
    // }
}
