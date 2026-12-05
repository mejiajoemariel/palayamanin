<?php
declare(strict_types=1);

/**
 * All money and palay figures for one crop cycle.
 *
 * Rules (from JM):
 * - Worker shares are a % of the GROSS harvest, before any other deduction.
 * - Cash advances (bale) are deducted from the share at settlement.
 * - Shares are paid in palay, cash, or both. Palay given to workers leaves inventory but is not a sale.
 * - Shares are a production cost.
 *
 * Palay that is not sold (unsold stock, worker shares) is valued at the cycle's palay price per kg,
 * or, if that is blank, at the average price of this cycle's sales.
 */
function cycle_summary(int $cycleId): array {
    $c = get_cycle($cycleId);
    $area = (float)$c['area_ha'] ?: 1.0;

    $expenses = (float)val('SELECT COALESCE(SUM(amount),0) FROM expense_allocations WHERE cycle_id = ?', [$cycleId]);
    $byStage = all('SELECT e.stage, SUM(a.amount) AS total FROM expense_allocations a JOIN expenses e ON e.id = a.expense_id
        WHERE a.cycle_id = ? GROUP BY e.stage', [$cycleId]);
    $stageTotals = array_fill_keys(STAGES, 0.0);
    foreach ($byStage as $r) $stageTotals[$r['stage']] = (float)$r['total'];

    $h = one('SELECT COALESCE(SUM(cavans*kg_per_cavan),0) AS kg, COALESCE(SUM(cavans),0) AS cav,
        COALESCE(SUM(area_harvested_ha),0) AS area FROM harvests WHERE cycle_id = ?', [$cycleId]);
    $grossKg = (float)$h['kg'];

    $s = one('SELECT COALESCE(SUM(cavans*kg_per_cavan),0) AS kg, COALESCE(SUM(cavans*kg_per_cavan*price_per_kg),0) AS amt
        FROM sales WHERE cycle_id = ?', [$cycleId]);
    $soldKg = (float)$s['kg'];
    $salesTotal = round((float)$s['amt'], 2);
    $paid = (float)val('SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN sales s ON s.id = p.sale_id WHERE s.cycle_id = ?', [$cycleId]);

    $price = $c['palay_price_per_kg'] !== null ? (float)$c['palay_price_per_kg'] : ($soldKg > 0 ? $salesTotal / $soldKg : 0.0);
    $priceSource = $c['palay_price_per_kg'] !== null ? 'set price' : ($soldKg > 0 ? 'average sale price' : 'none');

    $workers = [];
    $tot = ['pct' => 0.0, 'share_kg' => 0.0, 'share_value' => 0.0, 'advances' => 0.0, 'palay_kg' => 0.0, 'cash' => 0.0, 'balance' => 0.0];
    foreach (all('SELECT cw.*, w.name FROM cycle_workers cw JOIN workers w ON w.id = cw.worker_id WHERE cw.cycle_id = ? ORDER BY w.name', [$cycleId]) as $cw) {
        $w = worker_statement($cycleId, (int)$cw['worker_id'], (float)$cw['share_pct'], $grossKg, $price);
        $w += ['name' => $cw['name'], 'role' => $cw['role'], 'cw_id' => $cw['id']];
        $workers[] = $w;
        $tot['pct'] += $w['pct']; $tot['share_kg'] += $w['share_kg']; $tot['share_value'] += $w['share_value'];
        $tot['advances'] += $w['advances']; $tot['palay_kg'] += $w['palay_kg']; $tot['cash'] += $w['cash'];
        $tot['balance'] += $w['balance'];
    }
    // Advances or payouts to workers not (or no longer) assigned a share in this cycle still count as cash out.
    $extra = one('SELECT
        (SELECT COALESCE(SUM(amount),0) FROM cash_advances a WHERE a.cycle_id = ? AND a.worker_id NOT IN (SELECT worker_id FROM cycle_workers WHERE cycle_id = ?)) AS adv,
        (SELECT COALESCE(SUM(cash_amount),0) FROM worker_payouts p WHERE p.cycle_id = ? AND p.worker_id NOT IN (SELECT worker_id FROM cycle_workers WHERE cycle_id = ?)) AS cash,
        (SELECT COALESCE(SUM(palay_kg),0) FROM worker_payouts p WHERE p.cycle_id = ? AND p.worker_id NOT IN (SELECT worker_id FROM cycle_workers WHERE cycle_id = ?)) AS kg',
        array_fill(0, 6, $cycleId));

    $palayGivenKg = $tot['palay_kg'] + (float)$extra['kg'];
    $workerCashOut = $tot['advances'] + $tot['cash'] + (float)$extra['adv'] + (float)$extra['cash'];
    $unsoldKg = $grossKg - $soldKg - $palayGivenKg;

    // True profit: everything harvested, valued (sales at actual price, the rest at the palay price),
    // minus worker shares (full value, however paid) and cash expenses.
    $harvestValue = $salesTotal + max(0, $grossKg - $soldKg) * $price;
    $shareCost = $tot['share_value'];
    $trueProfit = $harvestValue - $shareCost - $expenses;
    // Cash profit: money actually received from buyers minus money actually paid out.
    $cashProfit = $paid - $expenses - $workerCashOut;
    $totalCost = $expenses + $shareCost;

    return [
        'cycle' => $c, 'area' => $area, 'expenses' => $expenses, 'stage_totals' => $stageTotals,
        'gross_kg' => $grossKg, 'cavans' => (float)$h['cav'], 'area_harvested' => (float)$h['area'],
        'yield_t_ha' => $grossKg / 1000 / $area, 'cav_per_ha' => (float)$h['cav'] / $area,
        'sold_kg' => $soldKg, 'sales_total' => $salesTotal, 'paid' => $paid, 'receivable' => $salesTotal - $paid,
        'price' => $price, 'price_source' => $priceSource,
        'workers' => $workers, 'w' => $tot, 'palay_given_kg' => $palayGivenKg, 'worker_cash_out' => $workerCashOut,
        'unsold_kg' => $unsoldKg, 'unsold_value' => max(0, $unsoldKg) * $price,
        'harvest_value' => $harvestValue, 'share_cost' => $shareCost,
        'true_profit' => $trueProfit, 'true_profit_ha' => $trueProfit / $area,
        'cash_profit' => $cashProfit, 'cash_profit_ha' => $cashProfit / $area,
        'total_cost' => $totalCost, 'cost_per_ha' => $totalCost / $area,
        'cost_per_kg' => $grossKg > 0 ? $totalCost / $grossKg : null,
        'expense_per_ha' => $expenses / $area,
    ];
}

/** Share, advances, payouts and balance for one worker in one cycle. Balance > 0 means you still owe the worker. */
function worker_statement(int $cycleId, int $workerId, float $pct, float $grossKg, float $price): array {
    $adv = (float)val('SELECT COALESCE(SUM(amount),0) FROM cash_advances WHERE cycle_id = ? AND worker_id = ?', [$cycleId, $workerId]);
    $po = one('SELECT COALESCE(SUM(palay_kg),0) AS kg, COALESCE(SUM(cash_amount),0) AS cash FROM worker_payouts WHERE cycle_id = ? AND worker_id = ?', [$cycleId, $workerId]);
    $shareKg = $grossKg * $pct / 100;
    $shareValue = $shareKg * $price;
    $palayKg = (float)$po['kg'];
    $cash = (float)$po['cash'];
    $balance = $shareValue - $adv - $palayKg * $price - $cash;
    return [
        'worker_id' => $workerId, 'pct' => $pct, 'share_kg' => $shareKg, 'share_value' => $shareValue,
        'advances' => $adv, 'net_due' => $shareValue - $adv, 'palay_kg' => $palayKg, 'palay_value' => $palayKg * $price,
        'cash' => $cash, 'balance' => $balance, 'balance_kg' => $price > 0 ? $balance / $price : null,
    ];
}
