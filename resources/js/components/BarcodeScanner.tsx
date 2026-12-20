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
    const video = useRef<HTMLVideoElement>(null);
    const report = useRef(onScan);
    report.current = onScan;
    const [problem, setProblem] = useState('');

    useEffect(() => {
        let stopped = false;
        let stream: MediaStream | undefined;
        let timer: number | undefined;

        async function start() {
            if (!navigator.mediaDevices) return setProblem('The camera only works over https. Type the barcode instead.');
            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } },
                });
            } catch (error) {
                const denied = error instanceof DOMException && error.name === 'NotAllowedError';
                if (!stopped) setProblem(denied ? 'Allow the camera to scan, or type the barcode.' : "Can't open the camera. Type the barcode instead.");
                return;
            }
            const element = video.current;
            if (stopped || !element) return stream.getTracks().forEach((track) => track.stop());

            try {
                element.srcObject = stream;
                await element.play();
                const detector = await createDetector();
                const look = async () => {
                    if (stopped) return;
                    const [found] = element.readyState >= 2 ? await detector.detect(element) : [];
                    if (stopped) return;
                    if (found) return report.current(found.rawValue);
                    timer = window.setTimeout(() => look().catch(fail), 120);
                };
                await look();
            } catch {
                fail();
            }
        }

        function fail() {
            if (!stopped) setProblem("The scanner didn't start. Type the barcode instead.");
        }

        start();
        return () => {
            stopped = true;
            window.clearTimeout(timer);
            stream?.getTracks().forEach((track) => track.stop());
        };
    }, []);

    if (problem) {
        return (
            <p role="alert" className="rounded-2xl bg-card p-4">
                {problem}
            </p>
        );
    }

    return (
        <div>
            <video ref={video} playsInline muted aria-label="Camera" className="aspect-[4/3] w-full rounded-2xl bg-card object-cover" />
            <p className="mt-2 text-center text-sm text-muted">Point the camera at the barcode</p>
        </div>
    );
}
