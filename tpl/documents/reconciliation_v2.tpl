<!DOCTYPE html>
<!--html lang="ru" onMouseOver="window.close();"-->
<html>

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Печать акта сверки - Система управления СНТ</title>

    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="//netdna.bootstrapcdn.com/bootstrap/3.3.2/css/bootstrap.min.css">
    <!-- Optional theme -->
    <link rel="stylesheet" href="//netdna.bootstrapcdn.com/bootstrap/3.3.2/css/bootstrap-theme.min.css">
    <!-- Latest compiled and minified JavaScript -->
</head>
<body>

<style type="text/css" media="print">
    div.page
    {
        page-break-after: always;
        page-break-inside: avoid;
    }
</style>

<style>
    .indications>thead>tr>th {
        padding: 2px;
        text-align: center;
    }

    .indications>tbody>tr>td {
        padding: 2px;
        text-align: center;
    }
</style>

<div class="container" style="width: 100%;">
    <div class="row">
        <div class="col-md-12">

            <table style="width: 100%;">
                <tr>
                    <td colspan="3" style="text-align: center;">
                        <h4>Акт сверки оплаты за электроэнергию участок №<?=$user_data['uchastok']; ?> договор №<?=$contract_num; ?></h4>
                        <h4>за период с <?= date( 'd.m.Y',strtotime($date_from)); ?> по <?= date( 'd.m.Y',strtotime($date_to)); ?></h4>
                    </td>
                </tr>
                <tr>
                    <td style="text-align: left;"><h5>СНТ "Двуречье"</h5></td>
                    <td style="text-align: right;" colspan="2"><h5>"___" _________________ 202__ г.</h5></td>
                </tr>
                <tr>
                    <td style="text-align: left;"></td>
                    <td style="text-align: right;" colspan="2"></td>
                </tr>
                <tr>
                    <td style="text-align: left; font-weight: 700;">Участок №: <?php echo $user_uchastok; ?></td>
                    <td style="text-align: right; font-weight: 700;">Электросчетчик Марка</td>
                    <td style="text-align: right; width: 200px; border-bottom: 1px solid #000;"><?php echo $user_sch_model; ?></td>
                </tr>
                <tr>
                    <td style="text-align: left; font-weight: 700;">Владелец: <?php echo $user_name; ?></td>
                    <td style="text-align: right; font-weight: 700;">№</td>
                    <td style="text-align: right; width: 200px; border-bottom: 1px solid #000;"><?php echo $user_sch_num; ?></td>
                </tr>
                <tr>
                    <td style="text-align: left; font-weight: 700;"></td>
                    <td style="text-align: right; font-weight: 700;">Пломба №</td>
                    <td style="text-align: right; width: 200px; border-bottom: 1px solid #000;"><?php echo $user_sch_plomb_num; ?></td>
                </tr>
            </table>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <p><u>Показания счетчика</u></p>
            <table class="table table-bordered table-condensed indications" style="font-size: 10px;">
                <thead>
                    <tr>
                        <th rowspan="3">Месяц</th>
                        <th colspan="5">A* T1</th>
                        <th colspan="5">A* T2</th>
                        <th rowspan="3">Общая сумма к оплате</th>
                    </tr>
                    <tr>
                        <th colspan="3">Показания (кВт*ч)</th>
                        <th rowspan="2">Тариф</th>
                        <th rowspan="2">Сумма к оплате</th>
                        <th colspan="3">Показания (кВт*ч)</th>
                        <th rowspan="2">Тариф</th>
                        <th rowspan="2">Сумма к оплате</th>
                    </tr>
                    <tr>
                        <th>Начало</th>
                        <th>Расход</th>
                        <th>Конец</th>
                        <th>Начало</th>
                        <th>Расход</th>
                        <th>Конец</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        foreach ($monthlyRows as $monthlyRow) {
                            extract($monthlyRow, EXTR_OVERWRITE);
                            ?>
                            <tr>
                                <td><?= $core->getMonthName($monthNum) . " " . $year?></td>
                                <td><?= $t1_ind['prev_indications'] ?></td>
                                <td><?= $t1_ind['Indications'] - $t1_ind['prev_indications'] ?></td>
                                <td><?= $t1_ind['Indications'] ?></td>
                                <td><?= round($t1_ind['additional'], 2) ?></td>
                                <td><?= round($t1_ind['additional_sum'], 2) ?></td>
                                <td><?= $t2_ind['prev_indications'] ?></td>
                                <td><?= $t2_ind['Indications'] - $t2_ind['prev_indications'] ?></td>
                                <td><?= $t2_ind['Indications'] ?></td>
                                <td><?= round($t2_ind['additional'], 2) ?></td>
                                <td><?= round($t2_ind['additional_sum'], 2) ?></td>
                                <td><?= round($t1_ind['additional_sum'] + $t2_ind['additional_sum'], 2)?></td>
                            </tr>
                            <?php
                        }
                    ?>
                    <tr>
                        <td colspan="5" style="font-weight: 700; text-align: left;">ИТОГО:</td>
                        <td style="font-weight: 700;"><?php echo sprintf("%01.2f", $count_sum_ind1); ?></td>
                        <td colspan="4" style="font-weight: 700;"></td>
                        <td style="font-weight: 700;"><?php echo sprintf("%01.2f", $count_sum_ind2); ?></td>
                        <td style="font-weight: 700;"><?php echo sprintf("%01.2f", $count_sum_ind1+$count_sum_ind2); ?></td>
                    </tr>

                </tbody>

            </table>
        </div>
    </div>


    <div class="row">
        <div class="col-md-12">
            <p><u>Оплаты</u></p>
            <table class="table table-bordered table-condensed" style="font-size: 10px;">
                <tr>
                    <th style="padding: 2px;">Дата</th>
                    <th style="padding: 2px;">Основание</th>
                    <th style="padding: 2px;">Сумма</th>
                </tr>
                <?php

                foreach ($result_user_payments as $user_payments) {
                    echo '<tr>';
                    echo '<td style="padding: 1px;">' . date( 'd.m.Y',strtotime($user_payments['date'])) . '</td>';
                    echo '<td style="padding: 1px;">' . $user_payments['comment'] . '</td>';
                    echo '<td style="padding: 1px;">' . $user_payments['amount'] . '</td>';
                    echo '</tr>';


                }
                ?>
                <tr>
                    <td colspan="2" style="font-weight: 700;">ИТОГО:</td>
                    <td style="font-weight: 700;"><?php echo sprintf("%01.2f", $sum_payments); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <?php

    $saldo_cuirsive = $core->num2str($saldo);
    ?>

    <div class="row">
        <div class="col-md-12">
            <p><u><b>Сальдо: <?php echo $saldo_name . ' ' . sprintf("%01.2f", $saldo) . ' ('.$saldo_cuirsive.')'; ?></b></u></p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <table style="width: 100%; text-align: center; margin-top: 30px; margin-bottom: 30px;">
                <tr>
                    <td>Сверку провели: </td>
                    <td>Хакало Владимир Олегович _______________</td>
                    <td><?php echo $user_name; ?> _______________</td>
                </tr>
            </table>
        </div>
    </div>
</div>

</body>
</html>
