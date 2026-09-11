<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL;

use PostNL\Shopware6\Service\PostNL\Label\Label;
use PostNL\Shopware6\Service\PostNL\Label\LabelDefaults;
use PostNL\Shopware6\Service\PostNL\Label\LabelInterface;
use PostNL\Shopware6\Service\PostNL\Label\MergedLabelResponse;
use PostNL\Shopware6\Service\PostNL\Label\PrinterFileType;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use ZipArchive;

abstract class AbstractShipmentService
{
    public function __construct(
        protected LabelService $labelService
    ) {}

    abstract public function getDecorated(): AbstractShipmentService;

    /**
     * @deprecated Generating barcodes is no longer supported as V4 can only generate domestic labels. Rely on automatic generation by the API for barcodes.
     * @return array<string, string>
     */
    abstract public function generateBarcodesForOrders(OrderCollection $orders, Context $context): array;

    /**
     * @return LabelInterface[]
     */
    abstract public function shipOrder(OrderEntity $order, bool $confirm, Context $context): array;

    abstract public function shipOrders(OrderCollection $orders, bool $confirm, Context $context): LabelInterface;

    /**
     * @param LabelInterface[]  $labels
     * @param string $labelFormat
     * @param string $pdfLabelFormat
     * @return LabelInterface
     * @throws \setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException
     * @throws \setasign\Fpdi\PdfParser\Filter\FilterException
     * @throws \setasign\Fpdi\PdfParser\PdfParserException
     * @throws \setasign\Fpdi\PdfParser\Type\PdfTypeException
     * @throws \setasign\Fpdi\PdfReader\PdfReaderException
     */
    protected function mergeLabels(
        array  $labels,
        string $labelFormat,
        string $pdfLabelFormat = LabelDefaults::LABEL_FORMAT_A4
    ): LabelInterface
    {
        switch ($labelFormat) {
            default:
            case PrinterFileType::PDF:
                return new MergedLabelResponse(PrinterFileType::PDF, $this->labelService->mergeLabels($labels, [], $pdfLabelFormat));
            case PrinterFileType::GIF:
            case PrinterFileType::JPG:
                //Merge into one zip
                if (count($labels) == 1) {
                    return new MergedLabelResponse($labelFormat, $labels[0]->getContent());
                }
                $base64ZipString = $this->zipImages($labels, $labelFormat);

                return new MergedLabelResponse('zip', $base64ZipString);
            case PrinterFileType::ZPL:
                //Merge into one string
                $mergedLabel = '';
                foreach ($labels as $label) {
                    $mergedLabel .= " " . base64_decode($label->getContent());
                }
                return new MergedLabelResponse(PrinterFileType::ZPL, base64_encode($mergedLabel));
        }
    }

    /**
     * @param Label[] $labels
     * @param string  $labelFormat
     * @return string
     */
    protected function zipImages(array $labels, string $labelFormat): string
    {
        $zip = new ZipArchive();
        $filePath = 'PostNL_Labels_' . date('YmdHis');
        $zip->open($filePath, ZipArchive::CREATE);

        foreach ($labels as $label) {
            $zip->addFromString(
                sprintf(
                    '%s_%s.%s',
                    $label->getBarcode(),
                    str_replace(' ', '_', $label->getType()),
                    $labelFormat
                ),
                base64_decode($label->getContent())
            );
        }

        $zip->close();
        return base64_encode(file_get_contents($filePath));
    }
}