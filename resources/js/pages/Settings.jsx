import { useEffect, useState } from 'react'
import { Form, InputNumber, Button, Divider, App as AntApp } from 'antd'
import { CheckCircleFilled, ArrowRightOutlined } from '@ant-design/icons'
import { api } from '../api'
import BrandLoader from '../components/BrandLoader'
import ZohoInventoryConnection from '../components/ZohoInventoryConnection'

// What the separate Pro plugin offers, as the readme lists it.
const PRO_FEATURES = [
  'Every customer field: phone, mobile, company and website, plus fixed text and order details',
  'Custom checkout fields, such as VAT or tax numbers, and your Zoho Inventory custom fields',
  'Customers kept up to date: new accounts, changed addresses and returning customers',
  'A warehouse location and salesperson on every sales order',
  'WooCommerce taxes sent as your Zoho Inventory tax rates',
  'An invoice and the customer payment recorded when the order is paid',
  'Stock levels brought from Zoho Inventory into WooCommerce',
  'Past orders sent in bulk, and a queue that retries a failed send on its own'
]

export default function Settings({ meta, onChanged }) {
  const { message } = AntApp.useApp()
  const [form] = Form.useForm()
  const [saving, setSaving] = useState(false)
  // The page waits on the payload, so the form takes it as initial values:
  // setFieldsValue would land on an unmounted form and be dropped.
  const [initial, setInitial] = useState(null)
  const [ready, setReady] = useState(false)

  useEffect(() => {
    api
      .get('/settings')
      .then(setInitial)
      .catch(e => message.error(e.message))
      .finally(() => setReady(true))
  }, [message])

  const save = async values => {
    setSaving(true)
    try {
      const saved = await api.post('/settings', values)
      form.setFieldsValue(saved)
      message.success('Settings saved.')
      onChanged?.()
    } catch (e) {
      message.error(e.message)
    } finally {
      setSaving(false)
    }
  }

  if (!ready) {
    return <BrandLoader />
  }

  return (
    <div style={{ maxWidth: 560 }}>
      <ZohoInventoryConnection actionKey={meta.actions[0]?.key} onChanged={onChanged} />

      <Form form={form} layout="vertical" initialValues={initial || undefined} onFinish={save}>
        <Divider plain>Logs</Divider>
        <Form.Item name="log_retention_days" label="Keep delivery logs for (days)">
          <InputNumber min={1} max={365} />
        </Form.Item>

        <Button type="primary" htmlType="submit" loading={saving}>
          Save settings
        </Button>
      </Form>

      {meta.pro_url && (
        <div className="wpi-pro-card">
          <div className="wpi-pro-card__head">
            <span className="wpi-pro-card__badge">PRO</span>
            <span className="wpi-pro-card__title">Get more out of Zoho Inventory</span>
          </div>
          <p className="wpi-pro-card__lead">
            Send orders to the right warehouse with their real tax rates, close the loop with an invoice
            and payment, and bring your past orders across — without losing one to a failed send.
          </p>
          <ul className="wpi-pro-card__list">
            {PRO_FEATURES.map(feature => (
              <li key={feature}>
                <CheckCircleFilled className="wpi-pro-card__check" />
                <span>{feature}</span>
              </li>
            ))}
          </ul>
          <div className="wpi-pro-card__foot">
            <a className="wpi-pro-card__cta" href={meta.pro_url} target="_blank" rel="noreferrer">
              Upgrade to Pro <ArrowRightOutlined />
            </a>
          </div>
        </div>
      )}
    </div>
  )
}
