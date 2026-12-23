let count = 0;
export default function uid(len) {
    return 'uid_' + String(++count).padStart(len || 11, '0');
}
