<?php

namespace App\Acl;

class SectionRoutes
{
    /**
     * list of routes which are allowed for any login user
     */
    public const ALLOW_ROUTES_FOR_ANY_LOGIN_USER = [
        "dashboard",
        "user.my-profile",
        "user.change-password"
    ];

    /**
     * list of routes for system admin role
     */
    public const ALLOW_ROUTES_FOR_SYSTEM_ADMIN = [
        'permissions.index',
        'permissions.assign',
        'permissions.assign_to_many',
        'permissions.ajax_delete',
        'permissions.ajax_get_permissions',
    ];

    /**
     * function to retrive all sections
     */
    public static function get()
    {
        $sections = [];

        $sections["Auto increaments"] = self::auto_increaments();
        $sections["Home"] = self::home();
        $sections["Department"] = self::department();
        $sections["Lead"] = self::lead();
        $sections["Quotation"] = self::quotation();
        $sections["Source"] = self::source();
        $sections["Complaint"] = self::complaint();
        $sections["Designation"] = self::designation();
        $sections["Proforma Invoice"] = self::proformainvoice();
        $sections["Employee"] = self::employee();
        $sections["Companies"] = self::companies();
        $sections["Cities"] = self::cities();
        $sections["Staff-type"] = self::stafftypes();
        $sections["Setting"] = self::settings();
        $sections["User"] = self::user();
        $sections["Role"] = self::role();
        $sections["Item"] = self::item();
        $sections["Unit"] = self::unit();
        $sections["Item Group"] = self::itemgroup();
        $sections["Ledger category"] = self::ledgercategory();
        $sections["Ledger Account"] = self::ledgeraccount();
        $sections["Ledger Payment"] = self::ledgerpayment();
        $sections["Item Category"] = self::itemcategory();
        $sections["Purchase Order"] = self::purchaseorders();
        $sections["Purchase Bill"] = self::purchasebill();
        $sections["Sale Order"] = self::saleorders();
        $sections["Sale Bill"] = self::salebill();
        $sections["Bom"] = self::bom();
        $sections["Job Card"] = self::jobcard();
        $sections["Stock Issue"] = self::stockissue();
        $sections["Issue Challan"] = self::issuechallan();
        $sections["Parties"] = self::parties();
        $sections["Brand"] = self::brand();
        $sections["Process"] = self::process();
        $sections["Warehouse"] = self::warehouse();
        $sections["Developer"] = self::developer();
        $sections["Report"] = self::report();

        return $sections;
    }

    protected static function commonRoutes($routePrefix)
    {
        $routes =  [
            "Summary" => [$routePrefix . ".index"],
            "Add" => [
                $routePrefix . ".create",
                $routePrefix . ".store"
            ],
            "Edit" => [
                $routePrefix . ".edit",
                $routePrefix . ".update"
            ],
            "Delete" => [$routePrefix . ".destroy"]
        ];

        return $routes;
    }

    private static function home()
    {
        $routes =  [
            "Dashbaord" => ["dashboard"],
        ];

        return $routes;
    }

    private static function designation()
    {
        $routePrefix = "designation";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function department()
    {
        $routePrefix = "department";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function lead()
    {
        $routePrefix = "lead";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }
    
    private static function quotation()
    {
        $routePrefix = "quotation";

        $routes = self::commonRoutes($routePrefix);
        $routes["Edit"][] = $routePrefix . ".updateMissed";

        return $routes;
    }

    private static function source()
    {
        $routePrefix = "source";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function complaint()
    {
        $routePrefix = "complaint";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function employee()
    {
        $routePrefix = "employee";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function companies()
    {
        $routePrefix = "companies";

        $routes = [];

        $routes["Summary"] = [$routePrefix . ".index"];
        $routes["Update"] = [$routePrefix . ".update"];

        return $routes;
    }

    private static function cities()
    {
        $routePrefix = "cities";

        $routes = self::commonRoutes($routePrefix);
        $routes["Option"] = [$routePrefix . ".options"];


        return $routes;
    }

    private static function stafftypes()
    {
        $routePrefix = "staff-type";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function settings()
    {
        $routePrefix = "settings";

        $routes = [];

        $routes["General"] = [$routePrefix . ".general"];

        return $routes;
    }

     private static function auto_increaments()
    {
        $routePrefix = "auto-increaments";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function user()
    {
        $routePrefix = "user";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function role()
    {
        $routePrefix = "role";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function item()
    {
        $routePrefix = "item";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function unit()
    {
        $routePrefix = "unit";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function itemcategory()
    {
        $routePrefix = "item-category";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function itemgroup()
    {
        $routePrefix = "item-group";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

      private static function ledgercategory()
    {
        $routePrefix = "ledger-category";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

     private static function ledgeraccount()
    {
        $routePrefix = "ledger-accounts";

        $routes = self::commonRoutes($routePrefix);
        $routes["Activate"] = [$routePrefix . ".activate"];
        $routes["Deactivate"] = [$routePrefix . ".de_activate"];
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["Set Opening Balance"] = [$routePrefix . ".set-opening-balance"];


        return $routes;
    }
    private static function ledgerpayment()
    {
        $routePrefix = "ledger-payments";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["Pay For Purchase"] = [$routePrefix . ".pay_for_purchase"];
        $routes["Receive For Sale"] = [$routePrefix . ".receive_for_sale"];
        $routes["Pay For Job Work"] = [$routePrefix . ".pay_for_job_work"];


        return $routes;
    }

    private static function purchaseorders()
    {
        $routePrefix = "purchase-orders";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["Print"] = [$routePrefix . ".print"];

        return $routes;
    }

      private static function purchasebill()
    {
        $routePrefix = "purchase-bill";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["PDF"] = [$routePrefix . ".pdf"];

        return $routes;
    }
   
     private static function saleorders()
    {
        $routePrefix = "sale-orders";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["Print"] = [$routePrefix . ".print"];

        return $routes;
    }

    private static function salebill()
    {
        $routePrefix = "sale-bill";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["PDF"] = [$routePrefix . ".pdf"];

        return $routes;
    }

    private static function bom()
    {
        $routePrefix = "bom";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function jobcard()
    {
        $routePrefix = "job-card";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function stockissue()
    {
        $routePrefix = "stock-issue";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function issuechallan()
    {
        $routePrefix = "issue-challan";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function proformainvoice()
    {
        $routePrefix = "proforma-invoice";

        $routes = self::commonRoutes($routePrefix);
        $routes["Csv"] = [$routePrefix . ".csv"];
        $routes["PDF"] = [$routePrefix . ".pdf"];

        return $routes;
    }

     private static function parties()
    {
        $routePrefix = "party";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }
  
    private static function brand()
    {
        $routePrefix = "brand";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function process()
    {
        $routePrefix = "process";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function warehouse()
    {
        $routePrefix = "warehouse";

        $routes = self::commonRoutes($routePrefix);

        return $routes;
    }

    private static function developer()
    {
        $routePrefix = "developer";

        $routes = [];

        $routes["SQL Log Summary"] = [$routePrefix . ".sql_log"];
        $routes["Laravel Routes Summary"] = [$routePrefix . ".laravel_routes_index"];

        return $routes;
    }

     private static function report()
    {
        $routes = [];

        $routes["Inventory"] = [
            "reports.inventory"
        ];

        $routes["Stock Movement"] = [
            "reports.stock_movement"
        ];

        $routes["Party Product"] = [
            "reports.party_products"
        ];

        $routes["Ledger Transactions"] = [
            "reports.ledger"
        ];

        return $routes;
    }
}
