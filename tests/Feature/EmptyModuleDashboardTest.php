<?php

namespace Tests\Feature;

use Tests\Support\MaterialTestCase;

class EmptyModuleDashboardTest extends MaterialTestCase
{
    public function test_module_entry_pages_only_show_their_heading_in_the_main_content(): void
    {
        foreach (['laporan' => 'Modul Laporan', 'legalitas' => 'Modul Legalitas', 'pengaturan' => 'Modul Pengaturan Aplikasi'] as $module => $title) {
            $response = $this->get(route('modul.'.$module));
            $response->assertOk()->assertSessionHas('active_module', $module);

            preg_match('/<main\b[^>]*>(.*?)<\/main>/s', $response->getContent(), $matches);
            $this->assertArrayHasKey(1, $matches);
            $this->assertSame($title, trim(strip_tags($matches[1])));
            $this->assertStringNotContainsString('module-home__grid', $matches[1]);
        }
    }
}
