import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input'];

    generate() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        let value = '';
        for (let i = 0; i < 10; i++) {
            value += chars[Math.floor(Math.random() * chars.length)];
        }
        this.inputTarget.value = value;
        this.inputTarget.type = 'text';
    }
}
