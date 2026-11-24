<?php

namespace App\Console\Commands;

use App\Services\AnimalScraperService;
use Illuminate\Console\Command;
use RuntimeException;

class ScrapeAnimalsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape:animals
                            {--pages=1 : Number of listing pages to scrape (1-50)}
                            {--all : Scrape all available listing pages}
                            {--no-images : Keep remote image URLs without downloading pictures locally}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrape captured cats (pictures and full text) from frydekmistek.cz';

    /**
     * Execute the console command.
     */
    public function handle(AnimalScraperService $scraper): int
    {
        $all = (bool) $this->option('all');
        $pages = $all ? null : max(1, (int) $this->option('pages'));
        $downloadImages = ! (bool) $this->option('no-images');

        $this->info('Starting scrape from '.AnimalScraperService::BASE_URL);

        try {
            $summary = $scraper->scrape($pages, $downloadImages);
        } catch (RuntimeException $e) {
            $this->error('Scrape failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Done: %d page(s), %d animal(s) found (%d created, %d updated), %d new image(s) downloaded.',
            $summary['pages_scraped'],
            $summary['animals_found'],
            $summary['created'],
            $summary['updated'],
            $summary['images_downloaded'],
        ));

        return self::SUCCESS;
    }
}
