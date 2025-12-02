export default async function handler(req, res) {
  // CORS headers
  res.setHeader('Access-Control-Allow-Origin', '*');
  res.setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');

  if (req.method === 'OPTIONS') {
    return res.status(200).end();
  }

  if (req.method !== 'POST') {
    return res.status(405).json({ error: 'Method not allowed' });
  }

  const API_KEY = process.env.HUGGINGFACE_API_KEY;
  const API_URL = 'https://router.huggingface.co/v1/chat/completions';

  if (!API_KEY) {
    return res.status(500).json({ error: 'API key not configured' });
  }

  try {
    const { message, conversation_history = [] } = req.body;

    if (!message) {
      return res.status(400).json({ error: 'Message is required' });
    }

    // Build messages array
    const messages = [
      {
        role: 'system',
        content: 'You are a helpful travel assistant for Easy Travel, a tour booking website. Help customers with booking tours, destinations, pricing, and travel questions. Be friendly, concise, and helpful.'
      },
      ...conversation_history,
      {
        role: 'user',
        content: message
      }
    ];

    // Call Hugging Face API
    const response = await fetch(API_URL, {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${API_KEY}`,
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        model: 'meta-llama/Llama-3.2-3B-Instruct',
        messages: messages,
        max_tokens: 200,
        temperature: 0.7,
        stream: false
      })
    });

    const data = await response.json();

    if (response.ok && data.choices?.[0]?.message?.content) {
      return res.status(200).json({
        generated_text: data.choices[0].message.content
      });
    } else {
      return res.status(response.status).json(data);
    }

  } catch (error) {
    console.error('Chatbot error:', error);
    return res.status(500).json({ error: 'Failed to process request' });
  }
}
