<?php

namespace Tests\Unit;

use App\Support\Hosts;
use Tests\TestCase;

class HostsTest extends TestCase
{
    public function test_it_classifies_hosts(): void
    {
        $this->assertSame('platform', Hosts::kind('pagezo.test'));
        $this->assertSame('admin', Hosts::kind('admin.pagezo.test'));
        $this->assertSame('site', Hosts::kind('mysite.pagezo.test'));
        $this->assertSame('custom', Hosts::kind('www.someshop.com'));
    }

    public function test_reserved_and_nested_labels_are_not_sites(): void
    {
        $this->assertNull(Hosts::siteSlug('www.pagezo.test'));
        $this->assertNull(Hosts::siteSlug('a.b.pagezo.test'));
        $this->assertSame('shop', Hosts::siteSlug('SHOP.pagezo.test'));
    }
}
