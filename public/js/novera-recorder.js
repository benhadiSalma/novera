const startButton = document.getElementById('record-start');
const stopButton = document.getElementById('record-stop');
const clearButton = document.getElementById('record-clear');
const recordStatus = document.getElementById('record-status');
const preview = document.getElementById('record-preview');
const audioInput = document.getElementById('audio');
const submitButton = document.getElementById('submit-button');

let recorder;
let stream;
let chunks = [];
let timer;
let previewUrl;

function releaseMicrophone() {
    stream?.getTracks().forEach(track => track.stop());
}

function clearRecording() {
    audioInput.value = '';

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    preview.removeAttribute('src');
    preview.hidden = true;

    clearButton.disabled = true;
}

startButton.addEventListener('click', async () => {
    try {
        startButton.disabled = true;

        clearRecording();

        stream = await navigator.mediaDevices.getUserMedia({
            audio: true,
            video: false
        });

        recorder = new MediaRecorder(stream);
        chunks = [];

        recorder.ondataavailable = event => {
            if (event.data.size > 0) {
                chunks.push(event.data);
            }
        };

        recorder.onstop = async () => {
            clearTimeout(timer);
            releaseMicrophone();

            stopButton.disabled = true;
            recordStatus.textContent = 'Opname voorbereiden...';

            try {
                const blob = new Blob(chunks, {
                    type: recorder.mimeType
                });

                const wav = await convertToWav(blob);

                const file = new File(
                    [wav],
                    'novera-recording.wav',
                    { type: 'audio/wav' }
                );

                const transfer = new DataTransfer();

                transfer.items.add(file);
                audioInput.files = transfer.files;

                previewUrl = URL.createObjectURL(file);

                preview.src = previewUrl;
                preview.hidden = false;

                clearButton.disabled = false;

                recordStatus.textContent =
                    'Opname klaar. U kunt de bestelling verwerken.';

            } catch (error) {
                recordStatus.textContent =
                    'De opname kon niet worden verwerkt.';
            }

            startButton.disabled = false;
            submitButton.disabled = false;
            audioInput.disabled = false;

            document.querySelectorAll('.source-tab')
                .forEach(tab => tab.disabled = false);
        };

        recorder.start();

        stopButton.disabled = false;
        submitButton.disabled = true;
        audioInput.disabled = true;

        document.querySelectorAll('.source-tab')
            .forEach(tab => tab.disabled = true);

        recordStatus.textContent = 'Opname bezig... Spreek nu.';

        timer = setTimeout(() => {
            if (recorder.state === 'recording') {
                recorder.stop();
            }
        }, 15000);

    } catch (error) {
        releaseMicrophone();

        startButton.disabled = false;

        recordStatus.textContent =
            'Geen toegang tot de microfoon. Controleer uw instellingen.';
    }
});

stopButton.addEventListener('click', () => {
    if (recorder?.state === 'recording') {
        recorder.stop();
    }
});

clearButton.addEventListener('click', () => {
    clearRecording();

    recordStatus.textContent = 'U kunt een nieuwe opname starten.';
});

audioInput.addEventListener('change', () => {
    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    preview.hidden = true;
    clearButton.disabled = !audioInput.files.length;
});

window.addEventListener('pagehide', releaseMicrophone);

async function convertToWav(blob) {
    const sampleRate = 16000;

    const context = new OfflineAudioContext(
        1,
        1,
        sampleRate
    );

    const decoded = await context.decodeAudioData(
        await blob.arrayBuffer()
    );

    const length = decoded.length;

    const buffer = new ArrayBuffer(44 + length * 2);
    const view = new DataView(buffer);

    function writeString(offset, value) {
        for (let i = 0; i < value.length; i++) {
            view.setUint8(offset + i, value.charCodeAt(i));
        }
    }

    writeString(0, 'RIFF');
    view.setUint32(4, 36 + length * 2, true);
    writeString(8, 'WAVE');
    writeString(12, 'fmt ');

    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true);
    view.setUint16(22, 1, true);
    view.setUint32(24, sampleRate, true);
    view.setUint32(28, sampleRate * 2, true);
    view.setUint16(32, 2, true);
    view.setUint16(34, 16, true);

    writeString(36, 'data');
    view.setUint32(40, length * 2, true);

    const channels = [];

    for (let c = 0; c < decoded.numberOfChannels; c++) {
        channels.push(decoded.getChannelData(c));
    }

    for (let i = 0; i < length; i++) {
        let sample = 0;

        for (const channel of channels) {
            sample += channel[i];
        }

        sample /= channels.length;
        sample = Math.max(-1, Math.min(1, sample));

        view.setInt16(
            44 + i * 2,
            sample < 0 ? sample * 32768 : sample * 32767,
            true
        );
    }

    return new Blob([buffer], { type: 'audio/wav' });
}