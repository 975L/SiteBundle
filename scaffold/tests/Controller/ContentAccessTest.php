<?php

namespace App\Tests\Controller;

use c975L\SiteBundle\Test\ContentAccessTestTrait;

// The site's own pages and redirects, checked by the bundle's trait - a check of the site's own goes below it
class ContentAccessTest extends FunctionalTestCase
{
    use ContentAccessTestTrait;
}
