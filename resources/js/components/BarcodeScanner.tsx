import { useEffect, useRef, useState } from 'react';

type Props = { onScan: (barcode: string) => void };

/** iPhones have no barcode reader in the browser, so this loads one, served by the app itself. */
async function createDetector() {
    const [{ BarcodeDetector, prepareZXingModule }, { default: wasmUrl }] = await Promise.all([
        import('barcode-detector/ponyfill'),
        import('zxing-wasm/reader/zxing_reader.wasm?url'),
    ]);
    prepareZXingModule({ overrides: { locateFile: (path: string, prefix: string) => (path.endsWith('.wasm') ? wasmUrl : prefix + path) } });
    return new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a'] });
}

/** Shows the back camera and reports the first barcode it reads. */
export function BarcodeScanner({ onScan }: Props) {
    const videoRef = useRef<HTMLVideoElement>(null);
    const onScanRef = useRef(onScan);
    onScanRef.current = onScan;
    const [errorMessage, setErrorMessage] = useState('');

    useEffect(() => {
        let unmounted = false;
        let cameraStream: MediaStream | undefined;
        let retryTimer: number | undefined;

        async function start() {
            if (!navigator.mediaDevices) return setErrorMessage('The camera only works over https. Type the barcode instead.');
            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
                });
            } catch (error) {
                const cameraDenied = error instanceof DOMException && error.name === 'NotAllowedError';
                if (!unmounted) setErrorMessage(cameraDenied ? 'Allow the camera to scan, or type the barcode.' : "Can't open the camera. Type the barcode instead.");
                return;
            }
            const videoElement = videoRef.current;
            if (unmounted || !videoElement) return cameraStream.getTracks().forEach((track) => track.stop());

            try {
                videoElement.srcObject = cameraStream;
                await videoElement.play();
                const detector = await createDetector();
                const detectBarcode = async () => {
                    if (unmounted) return;
                    const [detectedBarcode] = videoElement.readyState >= 2 ? await detector.detect(videoElement) : [];
                    if (unmounted) return;
                    if (detectedBarcode) return onScanRef.current(detectedBarcode.rawValue);
                    retryTimer = window.setTimeout(() => detectBarcode().catch(showStartError), 120);
                };
                await detectBarcode();
            } catch {
                showStartError();
            }
        }

        function showStartError() {
            if (!unmounted) setErrorMessage("The scanner didn't start. Type the barcode instead.");
        }

        start();
        return () => {
            unmounted = true;
            window.clearTimeout(retryTimer);
            cameraStream?.getTracks().forEach((track) => track.stop());
        };
    }, []);

    if (errorMessage) {
        return (
            <p role="alert" className="rounded-2xl bg-card p-4">
                {errorMessage}
            </p>
        );
    }

    return (
        <div>
            <video ref={videoRef} playsInline muted aria-label="Camera" className="aspect-[4/3] w-full rounded-2xl bg-card object-cover" />
            <p className="mt-2 text-center text-sm text-muted">Point the camera at the barcode</p>
        </div>
    );
}
