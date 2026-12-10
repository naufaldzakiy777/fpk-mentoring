<?php

namespace App\Services\Finance;

use App\Models\FpkMember;
use Illuminate\Support\Collection;

class FpkMemberNameMapper
{
    /**
     * Normalized Excel / typo aliases mapped to canonical active Generasi 3 FpkMember slugs.
     *
     * @var array<string, string>
     */
    private const ALIAS_TO_SLUG = [
        'audi' => 'fpk-g3-audi-putri-sadiwa',
        'audi putri sadiwa' => 'fpk-g3-audi-putri-sadiwa',
        'dariah juadah' => 'fpk-g3-dariah-jaudah',
        'dariah jaudah' => 'fpk-g3-dariah-jaudah',
        'erly putri zefani' => 'fpk-g3-erly-putry-zefani',
        'erly putry zefani' => 'fpk-g3-erly-putry-zefani',
        'mutia zahra nasution' => 'fpk-g3-mutia-zahra-nasution',
        'muhammad fauzi' => 'fpk-g3-muhammad-fauzi',
        'muhammad hafiz syabani' => 'fpk-g3-mhd-hafidz-syabani',
        'muhammad hafidz syabani' => 'fpk-g3-mhd-hafidz-syabani',
        'mhd hafidz syabani' => 'fpk-g3-mhd-hafidz-syabani',
        'mhd hafiz syabani' => 'fpk-g3-mhd-hafidz-syabani',
        'putri cahaya' => 'fpk-g3-putri-cahya-pratiwi',
        'putri cahya' => 'fpk-g3-putri-cahya-pratiwi',
        'putri cahya pratiwi' => 'fpk-g3-putri-cahya-pratiwi',
        'putri cahaya pratiwi' => 'fpk-g3-putri-cahya-pratiwi',
        'rangga aditya' => 'fpk-g3-rangga-aditya',
        'rahmat sang jaya gulo' => 'fpk-g3-rahmat-sang-jaya-gulo',
        'syarifah ade mastura' => 'fpk-g3-syarifah-ade-matsura',
        'syarifah ade matsura' => 'fpk-g3-syarifah-ade-matsura',
        'tegar firmansyah' => 'fpk-g3-tegar-firmansyah',
        'firly aditya' => 'fpk-g3-firly-aditya-sukmono',
        'firly aditya sukmono' => 'fpk-g3-firly-aditya-sukmono',
        'muhammad ghifari' => 'fpk-g3-muhammad-gifary',
        'muhammad gifary' => 'fpk-g3-muhammad-gifary',
        'muhammad naufal ozaki' => 'fpk-g3-muhammad-naufal-dzakiy',
        'muhammad naufal dzakiy' => 'fpk-g3-muhammad-naufal-dzakiy',
        'muhammad airel hasbi' => 'fpk-g3-muhammad-aireel-hasbi',
        'muhammad aireel hasbi' => 'fpk-g3-muhammad-aireel-hasbi',
        'muhammad jefry fadhil' => 'fpk-g3-m-jeffry-fadhil',
        'muhammad jeffry fadhil' => 'fpk-g3-m-jeffry-fadhil',
        'm jeffry fadhil' => 'fpk-g3-m-jeffry-fadhil',
        'm jefry fadhil' => 'fpk-g3-m-jeffry-fadhil',
        'irfan fauzan' => 'fpk-g3-irfan-fauzan',
        'suclyn agustirta' => 'fpk-g3-suclyn-agus-tirta',
        'suclyn agus tirta' => 'fpk-g3-suclyn-agus-tirta',
        'bagus prasetya nasution' => 'fpk-g3-bagus-prasetya-nasution',
    ];

    public static function normalize(string $name): string
    {
        $clean = mb_strtolower(trim($name), 'UTF-8');
        $clean = str_replace(["'", '’', '‘', '`', '.', ',', '-', '_'], ' ', $clean);
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Resolve a raw Excel/input member name safely to an existing active FpkMember.
     * Never creates duplicate members or accounts; returns null if unmatched or ambiguous.
     *
     * @param  Collection<int, FpkMember>|null  $activeMembers
     */
    public function resolve(string $rawName, ?Collection $activeMembers = null): ?FpkMember
    {
        $normalized = self::normalize($rawName);
        if ($normalized === '') {
            return null;
        }

        $members = $activeMembers ?? FpkMember::query()->active()->get();
        if ($members->isEmpty()) {
            return null;
        }

        $bySlug = $members->keyBy('slug');

        // 1. Explicit verified alias map
        if (isset(self::ALIAS_TO_SLUG[$normalized])) {
            $slug = self::ALIAS_TO_SLUG[$normalized];
            if ($bySlug->has($slug)) {
                return $bySlug->get($slug);
            }
        }

        // 2. Exact normalized match against active DB names
        $exactMatches = $members->filter(
            fn (FpkMember $member): bool => self::normalize($member->name) === $normalized
        );
        if ($exactMatches->count() === 1) {
            return $exactMatches->first();
        }

        // 3. Unique prefix match (e.g. shortened first/middle name)
        $prefixMatches = $members->filter(function (FpkMember $member) use ($normalized): bool {
            $candidate = self::normalize($member->name);

            return str_starts_with($candidate, $normalized.' ');
        });
        if ($prefixMatches->count() === 1) {
            return $prefixMatches->first();
        }

        // 4. Conservative Levenshtein fallback (distance <= 2 on strings >= 8 chars, unique winner)
        if (strlen($normalized) >= 8) {
            $bestDistance = PHP_INT_MAX;
            $candidates = [];

            foreach ($members as $member) {
                $candidate = self::normalize($member->name);
                $dist = levenshtein($normalized, $candidate);
                if ($dist <= 2 && $dist < $bestDistance) {
                    $bestDistance = $dist;
                    $candidates = [$member];
                } elseif ($dist === $bestDistance && $dist <= 2) {
                    $candidates[] = $member;
                }
            }

            if (count($candidates) === 1) {
                return $candidates[0];
            }
        }

        return null;
    }
}
