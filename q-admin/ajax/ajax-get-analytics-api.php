<?php 
require_once __DIR__ . '/../config.php';
require __DIR__ .'/../vendor/autoload.php';


use Google\Analytics\Data\V1beta\BetaAnalyticsDataClient;
use Google\Analytics\Data\V1beta\DateRange;
use Google\Analytics\Data\V1beta\Metric;
use Google\Analytics\Data\V1beta\Dimension;
use Google\Analytics\Data\V1beta\OrderBy;
use Google\Analytics\Data\V1beta\OrderBy\MetricOrderBy;
use Google\Analytics\Data\V1beta\FilterExpression;
use Google\Analytics\Data\V1beta\Filter;
use Google\Analytics\Data\V1beta\Filter\StringFilter;

// $propertyIdGA = '383567818';
$propertyIdGA = GOOGLE_ANALYTICS_PROPERTY_ID;

$numDaysStart = defined('GOOGLE_ANALYTICS_DAYS_AGO')
    ? (GOOGLE_ANALYTICS_DAYS_AGO ?? 7)
    : 7;

$startDate = $numDaysStart.'daysAgo';





if( $propertyIdGA )
{

    $client = new BetaAnalyticsDataClient([
        'credentials' => __DIR__ . '/../ga/named-container-337518-ef630bf3c930.json'
    ]);


    // 1) Páginas mais acessadas
    // ============================
    $pagesResponse = $client->runReport([
        'property'      => 'properties/' . $propertyIdGA,
        'dateRanges'    => [new DateRange(['start_date' => $startDate, 'end_date' => 'today'])],
        'dimensions'    => [new Dimension(['name' => 'pagePath'])],
        'metrics'       => [new Metric(['name' => 'screenPageViews'])],
        'limit'         => 10,
    ]);


    // 2) Usuários ativos
    // ============================
    $usersResponse = $client->runReport([
        'property'      => 'properties/' . $propertyIdGA,
        'dateRanges'    => [new DateRange(['start_date' => $startDate, 'end_date' => 'today'])],
        'metrics'       => [new Metric(['name' => 'activeUsers'])],
    ]);


    // 3) Sessões
    // ============================
    $sessionsResponse = $client->runReport([
        'property'      => 'properties/' . $propertyIdGA,
        'dateRanges'    => [new DateRange(['start_date' => $startDate, 'end_date' => 'today'])],
        'metrics'       => [new Metric(['name' => 'sessions'])],
    ]);


    // 4) Origem do tráfego (medium/source)
    // ============================
    $trafficResponse = $client->runReport([
        'property'      => 'properties/' . $propertyIdGA,
        'dateRanges'    => [new DateRange(['start_date' => $startDate, 'end_date' => 'today'])],
        'dimensions'    => [
            new Dimension(['name' => 'sessionSource']),
            new Dimension(['name' => 'sessionMedium'])
        ],
        'metrics'   => [new Metric(['name' => 'sessions'])],
        'limit'     => 10,
    ]);


    // 5) Dispositivos
    // ============================
    $deviceResponse = $client->runReport([
        'property'      => 'properties/' . $propertyIdGA,
        'dateRanges'    => [new DateRange(['start_date' => $startDate, 'end_date' => 'today'])],
        'dimensions'    => [new Dimension(['name' => 'deviceCategory'])],
        'metrics'       => [new Metric(['name' => 'sessions'])],
    ]);


    // 6) CIDADES
    // ============================
    $cityResponse = $client->runReport([
        'property'    => 'properties/' . $propertyIdGA,
        'dateRanges'  => [
            new DateRange([
                'start_date' => $startDate,
                'end_date' => 'today',
            ]),
        ],
        'dimensions'  => [
            new Dimension(['name' => 'city']),
        ],
        'metrics'     => [
            new Metric(['name' => 'sessions']),
        ],
        'dimensionFilter' => new FilterExpression([
            'filter' => new Filter([
                'field_name' => 'country',
                'string_filter' => new StringFilter([
                    'value' => 'Brazil',
                    'match_type' => StringFilter\MatchType::EXACT,
                ]),
            ]),
        ]),
        'orderBys' => [
            new OrderBy([
                'metric' => new MetricOrderBy([
                    'metric_name' => 'sessions',
                ]),
                'desc' => true,
            ]),
        ],
        'limit' => 10,
    ]);

}

?>



<?php if( $propertyIdGA ) { ?>

<h1 class="page-header mt60 waypoint animation_bottom animated"><span class="waypoint animation_scale animated fa fa-bar-chart"></span>Dados de acesso - Google Analytics</h1>

<p class="waypoint animation_bottom_d1 animated">Dados dos últimos <strong><?php echo $numDaysStart; ?> dias.</strong></p>

<div class="row mt30">
    <?php get_card_dashboard($usersResponse->getRows()[0]->getMetricValues()[0]->getValue(), 'Usuários Ativos', 'user-o', 'green', 3); ?>
    <?php get_card_dashboard($sessionsResponse->getRows()[0]->getMetricValues()[0]->getValue(), 'Sessões', 'mouse-pointer', 'blue', 3); ?>
</div>



<div class="row">

    <div class="col-xs-12 col-md-3 waypoint animation_bottom_d1 animated">
        <h3>Páginas mais acessadas</h3>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th data-sorter="false">Página</th>
                        <th data-sorter="false">Visitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagesResponse->getRows() as $row) { ?>
                    <tr>
                        <td><?=$row->getDimensionValues()[0]->getValue(); ?></td>
                        <td><?=$row->getMetricValues()[0]->getValue(); ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="col-xs-12 col-md-3 waypoint animation_bottom_d1 animated">
        <h3>Origem do tráfego</h3>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th data-sorter="false">Origem</th>
                        <th data-sorter="false">Visitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trafficResponse->getRows() as $row)
                    {
                        $source     = $row->getDimensionValues()[0]->getValue();
                        $sessions   = $row->getMetricValues()[0]->getValue();
                    ?>
                    <tr>
                        <td><?=$source; ?></td>
                        <td><?=$sessions; ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="col-xs-12 col-md-3 waypoint animation_bottom_d1 animated">
        <h3>Visitas por cidades</h3>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th data-sorter="false">Origem</th>
                        <th data-sorter="false">Visitas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cityResponse->getRows() as $row)
                    {
                        $city      = $row->getDimensionValues()[0]->getValue();
                        $sessions  = $row->getMetricValues()[0]->getValue();
                    ?>
                    <tr>
                        <td><?=$city; ?></td>
                        <td><?=$sessions; ?></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="col-xs-12 col-md-3 waypoint animation_bottom_d1 animated">
        <h3>Dispositivos</h3>

        <div class="well-body mt50">
            <canvas id="graphic-1" class="graphics"></canvas>
        </div>
    </div>

</div>






<script>

	const graphic_1 = document.getElementById('graphic-1');

  	const data_1 = {
  		labels : [<?php foreach ($deviceResponse->getRows() as $row) echo '"'.strtoupper($row->getDimensionValues()[0]->getValue()).'",'; ?>],
	  	datasets: [{
	    	label: 'Visitas',
	    	data: [<?php foreach ($deviceResponse->getRows() as $row) echo $row->getMetricValues()[0]->getValue().','; ?>],
	    	hoverOffset: 20,
	    	backgroundColor: ['#5665f2', '#a25af2', '#ff8f74'],
            borderColor: 'transparent',
            borderWidth: 0,
	  	}]
	};

	createGraphic(graphic_1, data_1);

</script>





<?php } ?>