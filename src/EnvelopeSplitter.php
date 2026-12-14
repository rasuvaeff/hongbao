<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao;

/**
 * Splits a {@see RedEnvelope} into per-part amounts in fen.
 *
 * Every implementation must uphold the envelope contract:
 *
 * - the parts sum to the envelope's total exactly, in integer fen;
 * - exactly {@see RedEnvelope::getCount()} parts are returned;
 * - every part is worth at least 1 fen.
 *
 * @api
 */
interface EnvelopeSplitter
{
    /**
     * Splits the envelope into per-part amounts in fen, in part order.
     *
     * @return list<int> One entry per part, each at least 1 fen, summing to the envelope total.
     */
    public function split(RedEnvelope $envelope): array;
}
