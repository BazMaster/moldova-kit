<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel\Console;

use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmUnavailable;
use BazMaster\MoldovaKit\Rates\RatesNotPublished;
use DateTimeImmutable;
use Illuminate\Console\Command;

/** Loads the rates of a day into the cache, so that no visitor waits for BNM. */
final class RatesCommand extends Command
{
    protected $signature = 'moldova-kit:rates {date? : Day as YYYY-MM-DD, today in Moldova if omitted}';

    protected $description = 'Load the official exchange rates of a day into the cache';

    public function handle(Bnm $bnm): int
    {
        $text = $this->argument('date');
        $date = is_string($text) ? self::parse($text) : null;

        if ($text !== null && $date === null) {
            $this->error('The date must be a real day written as YYYY-MM-DD, for example 2026-12-22.');

            return self::INVALID;
        }

        try {
            $sheet = $bnm->sheet($date);
        } catch (BnmUnavailable|RatesNotPublished $exception) {
            $this->error("The rates were not loaded. {$exception->getMessage()}");

            return self::FAILURE;
        }

        $day = $sheet->date->format('Y-m-d');

        if ($sheet->isStale) {
            $asked = $date?->format('Y-m-d') ?? 'today';
            $this->error("The rates were not loaded: BNM gave no rates for {$asked}. The last known rates are for {$day}.");

            return self::FAILURE;
        }

        $this->info("Rates for {$day}: ".count($sheet->rates).' currencies.');

        return self::SUCCESS;
    }

    /** Returns null for another format and for a day that does not exist, such as 2026-02-30. */
    private static function parse(string $text): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text);

        return $date !== false && $date->format('Y-m-d') === $text ? $date : null;
    }
}
